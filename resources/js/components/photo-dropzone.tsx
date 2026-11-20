import { useState, type ChangeEvent, type DragEvent } from 'react';

type PhotoDropzoneProps = {
    id: string;
    /** How many more photos may still be added. */
    remaining: number;
    busy: boolean;
    onAdd: (files: File[]) => void;
};

/**
 * Drop area for unit photos. It is a label around a real file input, so a
 * click, a tap and the keyboard all open the system file picker.
 */
export default function PhotoDropzone({
    id,
    remaining,
    busy,
    onAdd,
}: PhotoDropzoneProps) {
    const [dragging, setDragging] = useState(false);
    const full = remaining <= 0;
    const disabled = full || busy;

    function add(list: FileList | null) {
        const images = Array.from(list ?? []).filter((file) =>
            file.type.startsWith('image/'),
        );

        if (images.length > 0) {
            onAdd(images.slice(0, remaining));
        }
    }

    function handleDrop(event: DragEvent<HTMLLabelElement>) {
        event.preventDefault();
        setDragging(false);

        if (!disabled) {
            add(event.dataTransfer.files);
        }
    }

    function handleChange(event: ChangeEvent<HTMLInputElement>) {
        add(event.target.files);
        event.target.value = '';
    }

    let hint = `Bisa pilih beberapa sekaligus, tersisa ${remaining} foto.`;

    if (busy) {
        hint = 'Mengompres foto ke WebP...';
    } else if (full) {
        hint =
            'Batas jumlah foto tercapai. Hapus satu foto untuk menggantinya.';
    }

    return (
        <label
            htmlFor={id}
            onDragOver={(event) => {
                event.preventDefault();
                setDragging(!disabled);
            }}
            onDragLeave={() => setDragging(false)}
            onDrop={handleDrop}
            className={[
                'flex flex-col items-center justify-center gap-1 rounded-[16px] border-2 border-dashed px-4 py-8 text-center transition focus-within:border-primary',
                dragging
                    ? 'border-primary bg-primary-tint'
                    : 'border-border-input bg-canvas',
                disabled
                    ? 'cursor-not-allowed opacity-60'
                    : 'cursor-pointer hover:border-primary',
            ].join(' ')}
        >
            <svg
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth={1.8}
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
                className="mb-1 h-7 w-7 text-primary"
            >
                <path d="M12 16V4m0 0l-4 4m4-4l4 4" />
                <path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
            </svg>
            <span className="text-sm font-semibold text-ink">
                Seret foto ke sini atau{' '}
                <span className="text-primary">pilih dari perangkat</span>
            </span>
            <span className="text-xs text-muted">{hint}</span>
            <input
                id={id}
                type="file"
                accept="image/*"
                multiple
                disabled={disabled}
                onChange={handleChange}
                className="sr-only"
            />
        </label>
    );
}
