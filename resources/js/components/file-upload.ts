import type { AlpineStatic } from '../../../vendor/livewire/livewire/dist/livewire.esm';

/**
 * `x-data="fileUpload({ maxKb, accept })"` — drag & drop zone with progress.
 * Uses Livewire's upload events (livewire-upload-start/progress/finish/error) from the inner file input.
 */
export function registerFileUpload(Alpine: AlpineStatic): void {
    Alpine.data('fileUpload', (options: { maxKb: number | null; accept: string | null }) => ({
        dragging: false,
        uploading: false,
        progress: 0,
        error: null as string | null,
        fileName: null as string | null,
        /** The component's own element: in event handlers `$el` is the element that fired the event. */
        root: null as HTMLElement | null,

        init(): void {
            this.root = this.$el;
        },


        input(): HTMLInputElement | null {
            return (this.root ?? this.$el).querySelector<HTMLInputElement>('input[type="file"]');
        },

        browse(): void {
            this.input()?.click();
        },

        drop(event: DragEvent): void {
            this.dragging = false;
            const files = event.dataTransfer?.files;
            const input = this.input();

            if (!files || files.length === 0 || !input) {
                return;
            }

            const transfer = new DataTransfer();
            Array.from(files).forEach((file) => transfer.items.add(file));
            input.files = transfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        },

        changed(): void {
            const file = this.input()?.files?.[0];
            this.error = null;
            this.fileName = file?.name ?? null;

            if (file && options.maxKb !== null && file.size > options.maxKb * 1024) {
                this.error = `This file is ${this.size(Math.ceil(file.size / 1024))}. The limit is ${this.size(options.maxKb)}.`;
            }
        },

        start(): void {
            this.uploading = true;
            this.progress = 0;
        },

        advance(event: CustomEvent<{ progress: number }>): void {
            this.progress = event.detail.progress;
        },

        finish(): void {
            this.uploading = false;
            this.progress = 100;
        },

        fail(): void {
            this.uploading = false;
            const size = options.maxKb !== null ? ` up to ${this.size(options.maxKb)}` : '';
            const types = options.accept ? ` (${options.accept.replace(/,/g, ', ')})` : '';
            this.error = `The file could not be uploaded. Files${size}${types} are accepted. Check the file and try again.`;
        },

        size(kb: number): string {
            return kb >= 1024 ? `${Math.round((kb / 1024) * 10) / 10} MB` : `${kb} KB`;
        },
    }));
}
