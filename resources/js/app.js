import { Livewire } from "../../vendor/livewire/livewire/dist/livewire.esm";
import "../../vendor/yungifez/april-ui/dist/april.js";

const themeStorageKey = "theme";
const systemThemeQuery = window.matchMedia("(prefers-color-scheme: dark)");

function setTheme(theme) {
    const selectedTheme = ["light", "dark", "system"].includes(theme) ? theme : "system";
    const isDark = selectedTheme === "dark" || (selectedTheme === "system" && systemThemeQuery.matches);

    document.documentElement.classList.toggle("dark", isDark);
    document.documentElement.style.colorScheme = isDark ? "dark" : "light";
    window.localStorage.setItem(themeStorageKey, selectedTheme);
}

window.setTheme = setTheme;
setTheme(window.localStorage.getItem(themeStorageKey) ?? "system");

window.profilePhotoCropper = function profilePhotoCropper(config) {
    return {
        src: config.src,
        zoom: 1,
        offsetX: 0,
        offsetY: 0,
        naturalWidth: 0,
        naturalHeight: 0,
        frameSize: 192,
        dragging: false,
        lastX: 0,
        lastY: 0,
        lastScale: 1,
        commitCrop: Boolean(config.syncOnReady),
        imageStyle: "",

        ready() {
            const photo = this.$refs.photo;
            const frame = this.$refs.frame;

            if (!photo || !frame) {
                return;
            }

            this.naturalWidth = photo.naturalWidth;
            this.naturalHeight = photo.naturalHeight;
            this.frameSize = frame.clientWidth || 192;

            if (config.cropSize) {
                this.restoreCrop(config.cropX ?? 0, config.cropY ?? 0, config.cropSize);
            } else {
                this.zoom = 1;
                this.center();
            }

            this.sync();
        },

        coverScale() {
            if (this.naturalWidth === 0 || this.naturalHeight === 0) {
                return 1;
            }

            return Math.max(this.frameSize / this.naturalWidth, this.frameSize / this.naturalHeight);
        },

        scale() {
            return this.coverScale() * this.zoom;
        },

        center() {
            this.offsetX = (this.frameSize - this.naturalWidth * this.scale()) / 2;
            this.offsetY = (this.frameSize - this.naturalHeight * this.scale()) / 2;
            this.clamp();
        },

        restoreCrop(cropX, cropY, cropSize) {
            const scale = this.frameSize / cropSize;
            this.zoom = Math.min(3, Math.max(1, scale / this.coverScale()));
            this.offsetX = -cropX * this.scale();
            this.offsetY = -cropY * this.scale();
            this.clamp();
        },

        clamp() {
            const minX = this.frameSize - this.naturalWidth * this.scale();
            const minY = this.frameSize - this.naturalHeight * this.scale();
            this.offsetX = Math.min(0, Math.max(minX, this.offsetX));
            this.offsetY = Math.min(0, Math.max(minY, this.offsetY));
        },

        startDrag(event) {
            this.dragging = true;
            this.lastX = event.clientX;
            this.lastY = event.clientY;
            event.currentTarget.setPointerCapture(event.pointerId);
        },

        drag(event) {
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

        stopDrag() {
            this.dragging = false;
            this.commitCrop = true;
            this.sync();
        },

        zoomBy(amount) {
            const previousScale = this.scale();
            this.zoom = Math.min(3, Math.max(1, this.zoom + amount));
            this.repositionAfterZoom(previousScale);
        },

        applyZoom() {
            const previousScale = this.lastScale || this.scale();
            this.clampZoom();
            this.repositionAfterZoom(previousScale);
        },

        repositionAfterZoom(previousScale) {
            const centreX = (this.frameSize / 2 - this.offsetX) / previousScale;
            const centreY = (this.frameSize / 2 - this.offsetY) / previousScale;
            this.offsetX = this.frameSize / 2 - centreX * this.scale();
            this.offsetY = this.frameSize / 2 - centreY * this.scale();
            this.clamp();
            this.commitCrop = true;
            this.sync();
        },

        clampZoom() {
            this.zoom = Math.min(3, Math.max(1, Number(this.zoom) || 1));
        },

        sync(commit = true) {
            const scale = this.scale();
            this.lastScale = scale;
            this.imageStyle = `width:${this.naturalWidth * scale}px;height:${this.naturalHeight * scale}px;left:${this.offsetX}px;top:${this.offsetY}px;`;

            if (this.naturalWidth === 0 || !commit || !this.commitCrop) {
                return;
            }

            const cropSize = Math.max(1, Math.round(this.frameSize / scale));
            const cropX = Math.max(0, Math.round(-this.offsetX / scale));
            const cropY = Math.max(0, Math.round(-this.offsetY / scale));
            const maxX = Math.max(0, this.naturalWidth - cropSize);
            const maxY = Math.max(0, this.naturalHeight - cropSize);

            this.$wire.set("profilePhotoCropX", Math.min(cropX, maxX));
            this.$wire.set("profilePhotoCropY", Math.min(cropY, maxY));
            this.$wire.set("profilePhotoCropSize", Math.min(cropSize, this.naturalWidth, this.naturalHeight));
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
    setTheme(window.localStorage.getItem(themeStorageKey) ?? "system");
});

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

systemThemeQuery.addEventListener("change", () => {
    if (window.localStorage.getItem(themeStorageKey) === "system") {
        setTheme("system");
    }
});

Livewire.start();
