@props(['src', 'alt', 'caption'])

<div x-data class="inline-flex max-w-full">
    <button type="button" class="image-lightbox-trigger" @click="$refs.photo.showModal()" aria-label="View full-size photo: {{ $alt }}">
        {{ $slot }}
    </button>

    <dialog x-ref="photo" class="image-lightbox" aria-label="{{ $caption }}">
        <form method="dialog" class="image-lightbox-close">
            <button type="submit" aria-label="Close image preview">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
        </form>
        <img src="{{ $src }}" alt="{{ $alt }}">
        <p>{{ $caption }}</p>
    </dialog>
</div>
