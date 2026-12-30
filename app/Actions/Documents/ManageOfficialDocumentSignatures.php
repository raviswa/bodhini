<?php

namespace App\Actions\Documents;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditAction;
use App\Exceptions\InvalidValueException;
use App\Models\OfficialDocumentSeal;
use App\Models\OfficialDocumentSignatory;
use App\Models\School;
use App\Models\User;
use GdImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Keep the signatures and the seal a school puts on its certificates and letters.
 */
class ManageOfficialDocumentSignatures
{
    public const string PERMISSION = 'manage document signatures';

    /**
     * The largest upload accepted, in kilobytes.
     */
    public const int MAX_UPLOAD = 5120;

    private const int MAX_PIXELS = 25_000_000;

    public function __construct(private RecordAuditEvent $auditor) {}

    /**
     * Check whether this person may keep and apply the working school's signatures and seal.
     */
    public function mayManage(User $actor): bool
    {
        return current_school_id() !== null && !$actor->isPortalOnly() && $actor->can(self::PERMISSION);
    }

    /**
     * The signatories of the working school, in the order they were added.
     *
     * @return Collection<int, OfficialDocumentSignatory>
     */
    public function signatories(bool $withImages = true): Collection
    {
        return OfficialDocumentSignatory::query()->inSchool()->orderBy('id')
            ->get($withImages ? ['*'] : ['id', 'school_id', 'name', 'designation']);
    }

    public function findSignatory(int $id): ?OfficialDocumentSignatory
    {
        return OfficialDocumentSignatory::query()->inSchool()->find($id);
    }

    public function seal(): ?OfficialDocumentSeal
    {
        return OfficialDocumentSeal::query()->inSchool()->first();
    }

    public function hasSeal(): bool
    {
        return OfficialDocumentSeal::query()->inSchool()->exists();
    }

    /**
     * @throws InvalidValueException
     */
    public function saveSeal(UploadedFile $upload, User $actor): OfficialDocumentSeal
    {
        $schoolId = $this->authorize($actor);
        $image = $this->encode($upload, 360, 300);

        return DB::transaction(function () use ($schoolId, $image, $actor): OfficialDocumentSeal {
            School::query()->whereKey($schoolId)->lockForUpdate()->value('id');

            $seal = OfficialDocumentSeal::query()->updateOrCreate(['school_id' => $schoolId], ['image' => $image]);
            $this->auditor->record(AuditAction::OfficialDocumentSignatureChanged, $seal, ['change' => 'seal saved'], $actor, $schoolId);

            return $seal;
        });
    }

    /**
     * @throws InvalidValueException
     */
    public function removeSeal(User $actor): void
    {
        $schoolId = $this->authorize($actor);

        DB::transaction(function () use ($schoolId, $actor): void {
            $seal = $this->seal();

            if ($seal === null) {
                return;
            }

            $this->auditor->record(AuditAction::OfficialDocumentSignatureChanged, $seal, ['change' => 'seal removed'], $actor, $schoolId);
            $seal->delete();
        });
    }

    /**
     * Add a signatory, or change one. A changed signatory keeps their signature unless a new one is given.
     *
     * @throws InvalidValueException
     */
    public function saveSignatory(?OfficialDocumentSignatory $signatory, string $name, string $designation, ?UploadedFile $upload, User $actor): OfficialDocumentSignatory
    {
        $schoolId = $this->authorize($actor, $signatory);

        if ($signatory === null && $upload === null) {
            throw new InvalidValueException('Upload a signature for this signatory.');
        }

        $attributes = ['name' => trim($name), 'designation' => trim($designation)];

        if ($upload !== null) {
            $attributes['image'] = $this->encode($upload, 540, 180);
        }

        return DB::transaction(function () use ($signatory, $attributes, $actor, $schoolId): OfficialDocumentSignatory {
            $change = $signatory === null ? 'signatory added' : 'signatory changed';
            $signatory ??= new OfficialDocumentSignatory(['school_id' => $schoolId]);
            $signatory->fill($attributes)->save();

            $this->auditor->record(AuditAction::OfficialDocumentSignatureChanged, $signatory, [
                'change' => $change,
                'name' => $signatory->name,
                'designation' => $signatory->designation,
                'signature_replaced' => $change === 'signatory changed' && isset($attributes['image']),
            ], $actor, $schoolId);

            return $signatory;
        });
    }

    /**
     * @throws InvalidValueException
     */
    public function removeSignatory(OfficialDocumentSignatory $signatory, User $actor): void
    {
        $schoolId = $this->authorize($actor, $signatory);

        DB::transaction(function () use ($signatory, $actor, $schoolId): void {
            $this->auditor->record(AuditAction::OfficialDocumentSignatureChanged, $signatory, [
                'change' => 'signatory removed',
                'name' => $signatory->name,
                'designation' => $signatory->designation,
            ], $actor, $schoolId);
            $signatory->delete();
        });
    }

    /**
     * What a signed document adds to its content.
     *
     * The name and designation always come from the stored signatory, so a
     * signature never sits above somebody else's name.
     *
     * @return array<string, string>
     */
    public function marks(?OfficialDocumentSignatory $signatory, ?OfficialDocumentSeal $seal): array
    {
        $marks = [];

        if ($signatory !== null) {
            [$width, $height] = $this->fit($signatory->image, 180, 60);
            $marks['signatoryName'] = $signatory->name;
            $marks['signatoryDesignation'] = $signatory->designation;
            $marks['signatureImage'] = $signatory->image;
            $marks['signatureWidth'] = (string) $width;
            $marks['signatureHeight'] = (string) $height;
        }

        if ($seal !== null) {
            [$width, $height] = $this->fit($seal->image, 130, 100);
            $marks['sealImage'] = $seal->image;
            $marks['sealWidth'] = (string) $width;
            $marks['sealHeight'] = (string) $height;
        }

        return $marks;
    }

    /**
     * What the audit log keeps about the marks on an issued document.
     *
     * @return array<string, string|bool>
     */
    public function auditContext(?OfficialDocumentSignatory $signatory, ?OfficialDocumentSeal $seal): array
    {
        $context = [];

        if ($signatory !== null) {
            $context['signature_of'] = $signatory->name.' ('.$signatory->designation.')';
        }

        if ($seal !== null) {
            $context['seal_applied'] = true;
        }

        return $context;
    }

    /**
     * @throws InvalidValueException
     */
    private function authorize(User $actor, ?OfficialDocumentSignatory $signatory = null): int
    {
        $schoolId = current_school_id();

        if ($schoolId === null || !$this->mayManage($actor) || ($signatory !== null && $signatory->school_id !== $schoolId)) {
            throw new InvalidValueException('You cannot change the signatures or seal of this school.');
        }

        return $schoolId;
    }

    /**
     * Redraw the upload at a size fit for print, which also drops anything else the file carried.
     *
     * @throws InvalidValueException
     */
    private function encode(UploadedFile $upload, int $maxWidth, int $maxHeight): string
    {
        $contents = (string) file_get_contents($upload->getRealPath());
        $size = $contents === '' ? false : @getimagesizefromstring($contents);

        if ($size === false || !in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new InvalidValueException('Upload a PNG or JPG image.');
        }

        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new InvalidValueException('This image is too large. Crop it or make it smaller, then upload it again.');
        }

        $source = @imagecreatefromstring($contents);

        if (!$source instanceof GdImage) {
            throw new InvalidValueException('This image could not be read. Save it again as a PNG or JPG.');
        }

        imagepalettetotruecolor($source);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $maxWidth / $width, $maxHeight / $height);
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        if (!$canvas instanceof GdImage) {
            throw new InvalidValueException('This image could not be prepared. Try a smaller one.');
        }

        $isPng = $size[2] === IMAGETYPE_PNG;

        if ($isPng) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $transparent === false ? 0 : $transparent);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        if ($isPng) {
            imagepng($canvas, null, 9);
        } else {
            imagejpeg($canvas, null, 88);
        }
        $encoded = (string) ob_get_clean();

        if ($encoded === '') {
            throw new InvalidValueException('This image could not be prepared. Try a smaller one.');
        }

        return 'data:image/'.($isPng ? 'png' : 'jpeg').';base64,'.base64_encode($encoded);
    }

    /**
     * Size an image to fit a box on the page. The PDF renderer needs exact sizes.
     *
     * @return array{0: int, 1: int}
     */
    private function fit(string $image, int $maxWidth, int $maxHeight): array
    {
        $contents = (string) base64_decode(Str::after($image, ','), true);
        $size = $contents === '' ? false : @getimagesizefromstring($contents);

        if ($size === false || $size[0] < 1 || $size[1] < 1) {
            return [$maxWidth, $maxHeight];
        }

        $scale = min($maxWidth / $size[0], $maxHeight / $size[1]);

        return [max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale))];
    }
}
