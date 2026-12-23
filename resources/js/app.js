import { Livewire } from "../../vendor/livewire/livewire/dist/livewire.esm";
import "../../vendor/yungifez/april-ui/dist/april.js";

function schoolTheme() {
    const theme = document.documentElement.dataset.schoolTheme;

    return theme === "light" || theme === "dark" ? theme : "dark";
}

function setTheme(theme) {
    const selectedTheme = theme === "light" || theme === "dark" ? theme : schoolTheme();
    const isDark = selectedTheme === "dark";

    document.documentElement.dataset.schoolTheme = selectedTheme;
    document.documentElement.classList.toggle("dark", isDark);
    document.documentElement.style.colorScheme = isDark ? "dark" : "light";
}

window.setTheme = setTheme;
setTheme(schoolTheme());

window.profilePhotoCropper = function profilePhotoCropper(config) {
    const maxZoom = 4;

    return {
        src: config.src,
        zoom: 1,
        maxZoom,
        rotation: Number(config.cropRotation) || 0,
        offsetX: 0,
        offsetY: 0,
        naturalWidth: 0,
        naturalHeight: 0,
        sourceWidth: 0,
        sourceHeight: 0,
        frameSize: 192,
        framedSrc: "",
        baking: false,
        dragging: false,
        lastX: 0,
        lastY: 0,
        lastScale: 1,
        pointers: {},
        pinchDistance: 0,
        commitCrop: Boolean(config.syncOnReady),
        imageStyle: "",

        init() {
            this.$nextTick(() => {
                const photo = this.$refs.photo;
                const frame = this.$refs.frame;

                if (frame && typeof ResizeObserver !== "undefined") {
                    this.frameObserver = new ResizeObserver(() => this.measureFrame());
                    this.frameObserver.observe(frame);
                }

                if (photo?.complete && photo.naturalWidth > 0) {
                    this.ready();
                }
            });
        },

        measureFrame() {
            const frame = this.$refs.frame;

            if (!frame || this.naturalWidth === 0) {
                return;
            }

            const nextSize = frame.clientWidth || 192;

            if (nextSize === this.frameSize) {
                return;
            }

            this.frameSize = nextSize;
            this.clamp();
            this.sync(false);
        },

        ready() {
            const photo = this.$refs.photo;
            const frame = this.$refs.frame;

            if (!photo || !frame || photo.naturalWidth === 0 || this.baking) {
                return;
            }

            if (this.sourceWidth === 0) {
                this.sourceWidth = photo.naturalWidth;
                this.sourceHeight = photo.naturalHeight;
            }

            if (this.normalizedRotation() !== 0 && !photo.src.startsWith("data:")) {
                this.bakeRotation();
                return;
            }

            this.naturalWidth = photo.naturalWidth;
            this.naturalHeight = photo.naturalHeight;
            this.frameSize = frame.clientWidth || 192;

            if (this.framedSrc === photo.currentSrc && this.imageStyle !== "") {
                this.clamp();
                this.sync(false);
                return;
            }

            const crop = this.currentCrop();

            if (crop.size) {
                this.restoreCrop(crop.x, crop.y, crop.size);
            } else {
                this.zoom = 1;
                this.center();
            }

            this.framedSrc = photo.currentSrc;
            this.sync();
        },

        currentCrop() {
            return {
                x: this.$wire?.profilePhotoCropX ?? config.cropX ?? 0,
                y: this.$wire?.profilePhotoCropY ?? config.cropY ?? 0,
                size: this.$wire?.profilePhotoCropSize ?? config.cropSize,
                rotation: this.$wire?.profilePhotoCropRotation ?? config.cropRotation ?? 0,
            };
        },

        finite(value, fallback = 0) {
            const number = Number(value);

            return Number.isFinite(number) ? number : fallback;
        },

        safeZoom(value = this.zoom) {
            return Math.min(this.maxZoom, Math.max(1, this.finite(value, 1)));
        },

        normalizedRotation(value = this.rotation) {
            let degrees = Math.round(this.finite(value, 0)) % 360;

            if (degrees > 180) {
                degrees -= 360;
            }

            if (degrees < -180) {
                degrees += 360;
            }

            return degrees;
        },

        bakeRotation() {
            const photo = this.$refs.photo;

            if (!photo || this.sourceWidth === 0) {
                return;
            }

            if (this.normalizedRotation() === 0) {
                this.framedSrc = "";
                photo.src = this.src;
                return;
            }

            this.baking = true;
            const source = new Image();
            source.onload = () => {
                const radians = this.normalizedRotation() * Math.PI / 180;
                const sine = Math.abs(Math.sin(radians));
                const cosine = Math.abs(Math.cos(radians));
                const width = Math.max(1, Math.round(this.sourceWidth * cosine + this.sourceHeight * sine));
                const height = Math.max(1, Math.round(this.sourceWidth * sine + this.sourceHeight * cosine));
                const canvas = document.createElement("canvas");
                canvas.width = width;
                canvas.height = height;
                const context = canvas.getContext("2d");

                if (!context) {
                    this.baking = false;
                    return;
                }

                context.translate(width / 2, height / 2);
                context.rotate(radians);
                context.drawImage(source, -this.sourceWidth / 2, -this.sourceHeight / 2);
                this.framedSrc = "";
                this.baking = false;
                photo.src = canvas.toDataURL("image/png");
            };
            source.src = this.src;
        },

        coverScale() {
            if (this.naturalWidth === 0 || this.naturalHeight === 0 || this.frameSize === 0) {
                return 1;
            }

            let low = 0.01;
            let high = Math.max(this.frameSize / Math.min(this.sourceWidth || this.naturalWidth, this.sourceHeight || this.naturalHeight), 1) * 4;

            for (let step = 0; step < 24; step++) {
                const middle = (low + high) / 2;

                if (this.frameCovered(middle, (this.frameSize - this.naturalWidth * middle) / 2, (this.frameSize - this.naturalHeight * middle) / 2)) {
                    high = middle;
                } else {
                    low = middle;
                }
            }

            return high;
        },

        scale() {
            const scale = this.coverScale() * this.safeZoom();

            return Number.isFinite(scale) && scale > 0 ? scale : 1;
        },

        center() {
            this.offsetX = (this.frameSize - this.naturalWidth * this.scale()) / 2;
            this.offsetY = (this.frameSize - this.naturalHeight * this.scale()) / 2;
            this.clamp();
        },

        restoreCrop(cropX, cropY, cropSize) {
            const size = this.finite(cropSize, 0);

            if (size < 1) {
                this.zoom = 1;
                this.center();
                return;
            }

            const scale = this.frameSize / size;
            this.zoom = this.safeZoom(scale / this.coverScale());
            this.offsetX = -this.finite(cropX, 0) * this.scale();
            this.offsetY = -this.finite(cropY, 0) * this.scale();
            this.clamp();
        },

        frameCovered(scale, offsetX, offsetY) {
            return [[0, 0], [this.frameSize, 0], [0, this.frameSize], [this.frameSize, this.frameSize]]
                .every(([x, y]) => this.pointInPhoto(x, y, scale, offsetX, offsetY));
        },

        pointInPhoto(frameX, frameY, scale, offsetX, offsetY) {
            const canvasX = (frameX - offsetX) / scale;
            const canvasY = (frameY - offsetY) / scale;
            const radians = -this.normalizedRotation() * Math.PI / 180;
            const deltaX = canvasX - this.naturalWidth / 2;
            const deltaY = canvasY - this.naturalHeight / 2;
            const sourceX = deltaX * Math.cos(radians) - deltaY * Math.sin(radians) + this.sourceWidth / 2;
            const sourceY = deltaX * Math.sin(radians) + deltaY * Math.cos(radians) + this.sourceHeight / 2;

            return sourceX >= -0.5 && sourceY >= -0.5 && sourceX <= this.sourceWidth + 0.5 && sourceY <= this.sourceHeight + 0.5;
        },

        clamp() {
            this.zoom = this.safeZoom();
            this.rotation = this.normalizedRotation();

            const minX = this.frameSize - this.naturalWidth * this.scale();
            const minY = this.frameSize - this.naturalHeight * this.scale();
            this.offsetX = Math.min(0, Math.max(minX, this.finite(this.offsetX, 0)));
            this.offsetY = Math.min(0, Math.max(minY, this.finite(this.offsetY, 0)));

            if (this.frameCovered(this.scale(), this.offsetX, this.offsetY)) {
                return;
            }

            const centreX = (this.frameSize - this.naturalWidth * this.scale()) / 2;
            const centreY = (this.frameSize - this.naturalHeight * this.scale()) / 2;

            for (let step = 1; step <= 12; step++) {
                const nextX = this.offsetX + (centreX - this.offsetX) * (step / 12);
                const nextY = this.offsetY + (centreY - this.offsetY) * (step / 12);

                if (this.frameCovered(this.scale(), nextX, nextY)) {
                    this.offsetX = nextX;
                    this.offsetY = nextY;
                    return;
                }
            }

            this.offsetX = centreX;
            this.offsetY = centreY;
        },

        rotateBy(amount) {
            this.rotation = this.normalizedRotation(this.rotation + amount);
            this.applyRotation();
        },

        applyRotation() {
            this.rotation = this.normalizedRotation();
            this.commitCrop = true;
            this.bakeRotation();
        },

        startDrag(event) {
            this.pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
            event.currentTarget.setPointerCapture(event.pointerId);

            if (Object.keys(this.pointers).length === 2) {
                this.dragging = false;
                this.pinchDistance = this.pointerDistance();
                return;
            }

            this.dragging = true;
            this.lastX = event.clientX;
            this.lastY = event.clientY;
        },

        drag(event) {
            if (this.pointers[event.pointerId]) {
                this.pointers[event.pointerId] = { x: event.clientX, y: event.clientY };
            }

            if (Object.keys(this.pointers).length >= 2) {
                const distance = this.pointerDistance();

                if (this.pinchDistance > 0 && distance > 0) {
                    this.zoomTo(this.zoom * (distance / this.pinchDistance));
                }

                this.pinchDistance = distance;
                return;
            }

            if (!this.dragging) {
                return;
            }

            this.offsetX += event.clientX - this.lastX;
            this.offsetY += event.clientY - this.lastY;
            this.lastX = event.clientX;
            this.lastY = event.clientY;
            this.clamp();
            this.sync(false);
        },

        stopDrag(event) {
            if (event?.pointerId !== undefined) {
                delete this.pointers[event.pointerId];
            }

            if (Object.keys(this.pointers).length < 2) {
                this.pinchDistance = 0;
            }

            this.dragging = false;
            this.commitCrop = true;
            this.sync();
        },

        pointerDistance() {
            const points = Object.values(this.pointers);

            if (points.length < 2) {
                return 0;
            }

            return Math.hypot(points[0].x - points[1].x, points[0].y - points[1].y);
        },

        zoomBy(amount) {
            this.zoomTo(this.zoom + amount);
        },

        applyZoom() {
            this.zoomTo(this.zoom);
        },

        zoomTo(nextZoom) {
            const previousScale = Number.isFinite(this.lastScale) && this.lastScale > 0 ? this.lastScale : this.scale();
            this.zoom = this.safeZoom(nextZoom);
            this.repositionAfterZoom(previousScale);
        },

        repositionAfterZoom(previousScale) {
            const scale = Number.isFinite(previousScale) && previousScale > 0 ? previousScale : this.scale();
            const centreX = (this.frameSize / 2 - this.finite(this.offsetX, 0)) / scale;
            const centreY = (this.frameSize / 2 - this.finite(this.offsetY, 0)) / scale;
            this.offsetX = this.frameSize / 2 - centreX * this.scale();
            this.offsetY = this.frameSize / 2 - centreY * this.scale();
            this.clamp();
            this.commitCrop = true;
            this.sync();
        },

        sync(commit = true) {
            const scale = this.scale();
            const width = this.naturalWidth * scale;
            const height = this.naturalHeight * scale;
            this.lastScale = scale;

            if (![width, height, this.offsetX, this.offsetY].every((value) => Number.isFinite(value))) {
                this.imageStyle = "";
                return;
            }

            this.imageStyle = `width:${width}px;height:${height}px;left:${this.offsetX}px;top:${this.offsetY}px;max-width:none;max-height:none;`;

            if (this.naturalWidth === 0 || !commit || !this.commitCrop || !this.$wire) {
                return;
            }

            const cropSize = Math.max(1, Math.round(this.frameSize / scale));
            const cropX = Math.max(0, Math.round(-this.offsetX / scale));
            const cropY = Math.max(0, Math.round(-this.offsetY / scale));
            const maxX = Math.max(0, this.naturalWidth - cropSize);
            const maxY = Math.max(0, this.naturalHeight - cropSize);

            this.$wire.set("profilePhotoCropX", Math.min(cropX, maxX), false);
            this.$wire.set("profilePhotoCropY", Math.min(cropY, maxY), false);
            this.$wire.set("profilePhotoCropSize", Math.min(cropSize, this.naturalWidth, this.naturalHeight), false);
            this.$wire.set("profilePhotoCropRotation", this.normalizedRotation(), false);
        },
    };
};

window.commandPalette = function commandPalette(items) {
    return {
        items,
        open: false,
        query: "",
        selectedIndex: 0,

        init() {
            this.$watch("query", () => {
                this.selectedIndex = 0;
                this.$nextTick(() => this.$refs.results?.scrollTo({ top: 0 }));
            });
        },

        get filteredItems() {
            const query = this.query.trim().toLocaleLowerCase();

            if (query === "") {
                return this.items;
            }

            return this.items.filter((item) => item.keywords.toLocaleLowerCase().includes(query));
        },

        openPalette() {
            this.open = true;
            this.query = "";
            this.selectedIndex = 0;
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
                this.$refs.results?.scrollTo({ top: 0 });
            });
        },

        closePalette() {
            this.open = false;
            this.query = "";
            this.selectedIndex = 0;
        },

        handleKeydown(event) {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
                event.preventDefault();
                this.open ? this.closePalette() : this.openPalette();

                return;
            }

            if (!this.open) {
                return;
            }

            if (event.key === "Escape") {
                event.preventDefault();
                this.closePalette();

                return;
            }

            if (event.key === "ArrowDown") {
                event.preventDefault();
                this.moveSelection(1);

                return;
            }

            if (event.key === "ArrowUp") {
                event.preventDefault();
                this.moveSelection(-1);

                return;
            }

            if (event.key === "Enter" && this.filteredItems[this.selectedIndex]) {
                event.preventDefault();
                const url = this.filteredItems[this.selectedIndex].url;

                if (window.Livewire?.navigate) {
                    window.Livewire.navigate(url);
                } else {
                    window.location.assign(url);
                }

                this.closePalette();
            }
        },

        moveSelection(direction) {
            if (this.filteredItems.length === 0) {
                return;
            }

            this.selectedIndex = Math.max(
                0,
                Math.min(this.selectedIndex + direction, this.filteredItems.length - 1),
            );

            this.$nextTick(() => {
                this.$refs.results?.querySelector(
                    `[data-command-index="${this.selectedIndex}"]`,
                )?.scrollIntoView({ block: "nearest" });
            });
        },
    };
};

window.locationFields = function locationFields(configuration) {
    return {
        country: configuration.country ?? "",
        state: configuration.state ?? "",
        city: configuration.city ?? "",
        states: [],
        cities: [],
        loading: false,
        requestId: 0,

        async loadCountry(preserveSelection = true) {
            const requestId = ++this.requestId;
            const selectedState = preserveSelection ? this.state : "";
            const selectedCity = preserveSelection ? this.city : "";

            this.states = [];
            this.cities = [];
            this.state = "";
            this.city = "";

            if (!this.country) {
                return;
            }

            this.loading = true;

            try {
                const country = encodeURIComponent(this.country);
                const [statesResponse, citiesResponse] = await Promise.all([
                    fetch(configuration.statesUrl + "?country=" + country, {
                        headers: { Accept: "application/json" },
                    }),
                    fetch(configuration.citiesUrl + "?country=" + country, {
                        headers: { Accept: "application/json" },
                    }),
                ]);

                if (requestId !== this.requestId) {
                    return;
                }

                this.states = statesResponse.ok ? await statesResponse.json() : [];
                this.cities = citiesResponse.ok ? await citiesResponse.json() : [];
                this.state = this.states.includes(selectedState) ? selectedState : "";
                this.city = selectedCity;
            } finally {
                if (requestId === this.requestId) {
                    this.loading = false;
                }
            }
        },
    };
};

document.addEventListener("livewire:navigated", () => {
    setTheme(schoolTheme());
});

function applySavedSchoolAppearance(event) {
    const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
    setTheme(detail?.appearance);
}

window.addEventListener("school-appearance-saved", applySavedSchoolAppearance);
document.addEventListener("school-appearance-saved", applySavedSchoolAppearance);

document.addEventListener("submit", (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.submitting === "true") {
        event.preventDefault();

        return;
    }

    const deleteMethod = form.querySelector('input[name="_method"][value="DELETE" i]');

    if (deleteMethod && form.dataset.confirm !== "false") {
        const message = form.dataset.confirm ?? "Delete this item? This action cannot be undone.";

        if (!window.confirm(message)) {
            event.preventDefault();

            return;
        }
    }

    form.dataset.submitting = "true";

    submitButtonsOf(form).forEach((submitButton) => {
        submitButton.disabled = true;
        submitButton.setAttribute("aria-busy", "true");
    });

    // A PDF download leaves this page open, so the button must come back.
    if (form.dataset.download === "true") {
        window.setTimeout(() => releaseForm(form), 2500);
    }
}, true);

function submitButtonsOf(form) {
    return form.querySelectorAll('button:not([type]), button[type="submit"], input[type="submit"]');
}

function releaseForm(form) {
    delete form.dataset.submitting;

    submitButtonsOf(form).forEach((submitButton) => {
        submitButton.disabled = false;
        submitButton.removeAttribute("aria-busy");
    });
}

function isLivewireForm(form) {
    return form.getAttributeNames().some((name) => name.startsWith("wire:submit"));
}

/**
 * Page restores retain disabled submit buttons. Release them so the form can submit again.
 */
function releaseSubmittedForms() {
    document.querySelectorAll('form[data-submitting="true"]').forEach(releaseForm);
}

/**
 * Livewire submissions do not trigger page navigation events.
 * Release their buttons when the request succeeds or fails.
 */
function releaseLivewireForms() {
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
        if (isLivewireForm(form)) {
            releaseForm(form);
        }
    });
}

window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
        releaseSubmittedForms();
    }
});

document.addEventListener("livewire:navigated", releaseSubmittedForms);

document.addEventListener("livewire:init", () => {
    Livewire.hook("commit", ({ respond, fail }) => {
        respond(releaseLivewireForms);
        fail(releaseLivewireForms);
    });
});


Livewire.start();
