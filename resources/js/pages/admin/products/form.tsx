import {
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/Admin/ProductController';
import FormField, { fieldClass } from '@/components/form-field';
import PhotoDropzone from '@/components/photo-dropzone';
import UnitIdentityFields from '@/components/unit-identity-fields';
import AdminLayout from '@/layouts/admin-layout';
import { compressAllToWebp } from '@/lib/image';
import type { AppleSeries, Product, SelectOption } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import {
    useEffect,
    useRef,
    useState,
    type FormEvent,
    type ReactNode,
} from 'react';

type ProductFormData = {
    brand_id: string;
    name: string;
    imei: string;
    variant: string;
    battery_health: string;
    completeness: string;
    icloud_status: string;
    region: string;
    true_tone: string;
    face_id: string;
    physical_condition: string;
    service_history: string;
    qc_checklist: string[];
    qc_passed: boolean;
    qc_notes: string;
    warranty_days: string;
    cost_price: string;
    price_min: string;
    price_max: string;
    is_featured: boolean;
    status: string;
    kept_images: string[];
    images: File[];
};

type NewPhoto = { file: File; url: string };

const UPLOADABLE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/** Stored prices arrive as "4000000.00"; the inputs take whole rupiah. */
function wholeRupiah(value?: string): string {
    return value ? String(Number(value)) : '';
}

export default function ProductForm({
    product,
    brands,
    statuses,
    qcItems,
    sensorStates,
    maxImages,
    maxPhotoKilobytes,
    appleBrandIds,
    appleSeries,
}: {
    product: Product | null;
    brands: SelectOption[];
    statuses: SelectOption[];
    qcItems: SelectOption[];
    sensorStates: string[];
    maxImages: number;
    maxPhotoKilobytes: number;
    appleBrandIds: number[];
    appleSeries: AppleSeries[];
}) {
    const isEdit = product !== null;
    const [compressing, setCompressing] = useState(false);
    const [newPhotos, setNewPhotos] = useState<NewPhoto[]>([]);
    const [photoNotice, setPhotoNotice] = useState<string | null>(null);
    const previewUrls = useRef<string[]>([]);
    const errorSummary = useRef<HTMLDivElement>(null);

    const form = useForm<ProductFormData>({
        brand_id: product?.brand_id?.toString() ?? '',
        name: product?.model_name ?? '',
        imei: product?.imei ?? '',
        variant: product?.variant ?? '',
        battery_health: product?.battery_health?.toString() ?? '',
        completeness: product?.completeness ?? 'Unit, kabel charger, box',
        icloud_status: product?.icloud_status ?? 'Aman · sudah logout',
        region: product?.region ?? 'Indonesia (PA/A)',
        true_tone: product?.true_tone ?? sensorStates[0],
        face_id: product?.face_id ?? sensorStates[0],
        physical_condition: product?.physical_condition ?? 'Sangat baik, mulus',
        service_history: product?.service_history ?? 'Belum pernah servis',
        qc_checklist: product?.qc_checklist ?? [],
        qc_passed: product?.qc_passed ?? false,
        qc_notes: product?.qc_notes ?? '',
        warranty_days: product?.warranty_days?.toString() ?? '30',
        cost_price: wholeRupiah(product?.cost_price),
        price_min: wholeRupiah(product?.price_min),
        price_max: wholeRupiah(product?.price_max),
        is_featured: product?.is_featured ?? false,
        status: product?.status ?? 'AVAILABLE',
        kept_images: product?.images ?? [],
        images: [],
    });

    const { data, setData, errors, processing } = form;
    const photoCount = data.kept_images.length + newPhotos.length;
    const errorMessages = [...new Set(Object.values(errors))];
    const photoError = Object.entries(errors).find(
        ([key]) =>
            key.startsWith('images') ||
            key.startsWith('kept_images') ||
            key.startsWith('gallery_files') ||
            key.startsWith('main_image_file'),
    )?.[1];

    useEffect(() => {
        const urls = previewUrls.current;

        return () => urls.forEach((url) => URL.revokeObjectURL(url));
    }, []);

    function syncNewPhotos(photos: NewPhoto[]) {
        setNewPhotos(photos);
        setData(
            'images',
            photos.map((photo) => photo.file),
        );
    }

    async function addPhotos(files: File[]) {
        setCompressing(true);

        const compressed = await compressAllToWebp(files);
        const maxBytes = maxPhotoKilobytes * 1024;
        const accepted = compressed.filter(
            (file) =>
                UPLOADABLE_TYPES.includes(file.type) && file.size <= maxBytes,
        );
        const rejected = files.filter(
            (_, position) => !accepted.includes(compressed[position]),
        );

        setPhotoNotice(
            rejected.length > 0
                ? `${rejected.map((file) => file.name).join(', ')} tidak bisa dipakai. Gunakan foto JPG, PNG, atau WebP berukuran di bawah ${(maxPhotoKilobytes / 1024).toFixed(1)} MB. Foto HEIC dari iPhone perlu diubah ke JPG dulu.`
                : null,
        );

        const added = accepted.map((file) => {
            const url = URL.createObjectURL(file);
            previewUrls.current.push(url);

            return { file, url };
        });

        syncNewPhotos([...newPhotos, ...added]);
        setCompressing(false);
    }

    function removeNewPhoto(url: string) {
        URL.revokeObjectURL(url);
        syncNewPhotos(newPhotos.filter((photo) => photo.url !== url));
    }

    function removeKeptImage(path: string) {
        setData(
            'kept_images',
            data.kept_images.filter((kept) => kept !== path),
        );
    }

    function toggleQcItem(value: string, checked: boolean) {
        setData(
            'qc_checklist',
            checked
                ? [...data.qc_checklist, value]
                : data.qc_checklist.filter((item) => item !== value),
        );
    }

    function submit(event: FormEvent) {
        event.preventDefault();

        const options = {
            forceFormData: true,
            preserveScroll: true,
            onError: () => {
                // Errors can sit far from the save button, so bring the
                // summary into view instead of failing silently.
                requestAnimationFrame(() => {
                    errorSummary.current?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start',
                    });
                    errorSummary.current?.focus({ preventScroll: true });
                });
            },
        };

        if (isEdit) {
            form.post(update.url(product.id), options);

            return;
        }

        form.post(store.url(), options);
    }

    const thumbnails = [
        ...data.kept_images.map((path) => ({
            key: path,
            src: product?.image_urls[product.images.indexOf(path)] ?? '',
            remove: () => removeKeptImage(path),
        })),
        ...newPhotos.map((photo) => ({
            key: photo.url,
            src: photo.url,
            remove: () => removeNewPhoto(photo.url),
        })),
    ];

    return (
        <AdminLayout
            title={isEdit ? `Ubah Unit: ${product.model_name}` : 'Tambah Unit'}
            actions={
                <Link
                    href={index.url()}
                    className="text-sm font-semibold text-primary hover:text-primary-hover"
                >
                    Kembali ke daftar
                </Link>
            }
        >
            <Head title={isEdit ? 'Ubah Unit' : 'Tambah Unit'} />

            <form onSubmit={submit} className="flex flex-col gap-6">
                {errorMessages.length > 0 && (
                    <div
                        ref={errorSummary}
                        role="alert"
                        tabIndex={-1}
                        className="scroll-mt-6 rounded-[12px] bg-canvas p-4 text-sm text-danger outline-none"
                    >
                        <p className="font-semibold">
                            Unit belum tersimpan. Periksa isian berikut:
                        </p>
                        <ul className="mt-2 list-disc space-y-1 pl-5">
                            {errorMessages.map((message) => (
                                <li key={message}>{message}</li>
                            ))}
                        </ul>
                    </div>
                )}

                <Section title="Identitas Unit">
                    <UnitIdentityFields
                        value={{
                            brand_id: data.brand_id,
                            name: data.name,
                            variant: data.variant,
                        }}
                        errors={{
                            brand_id: errors.brand_id,
                            name: errors.name,
                            variant: errors.variant,
                        }}
                        brands={brands}
                        appleBrandIds={appleBrandIds}
                        appleSeries={appleSeries}
                        onChange={(changes) =>
                            setData((previous) => ({
                                ...previous,
                                ...changes,
                            }))
                        }
                    />

                    <FormField label="IMEI" error={errors.imei} htmlFor="imei">
                        <input
                            id="imei"
                            type="text"
                            inputMode="numeric"
                            value={data.imei}
                            onChange={(event) =>
                                setData('imei', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>
                </Section>

                <Section title="Harga & Status">
                    <FormField
                        label="Harga Modal (Rp)"
                        error={errors.cost_price}
                        htmlFor="cost_price"
                    >
                        <input
                            id="cost_price"
                            type="number"
                            min={0}
                            step="1000"
                            value={data.cost_price}
                            onChange={(event) =>
                                setData('cost_price', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Harga Terendah (Rp)"
                        hint="Pembeli melihat kisaran dari angka ini..."
                        error={errors.price_min}
                        htmlFor="price_min"
                    >
                        <input
                            id="price_min"
                            type="number"
                            min={0}
                            step="1000"
                            value={data.price_min}
                            onChange={(event) =>
                                setData('price_min', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Harga Tertinggi (Rp)"
                        hint="...sampai angka ini. Samakan jika harganya pasti."
                        error={errors.price_max}
                        htmlFor="price_max"
                    >
                        <input
                            id="price_max"
                            type="number"
                            min={0}
                            step="1000"
                            value={data.price_max}
                            onChange={(event) =>
                                setData('price_max', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Status"
                        error={errors.status}
                        htmlFor="status"
                    >
                        <select
                            id="status"
                            value={data.status}
                            onChange={(event) =>
                                setData('status', event.target.value)
                            }
                            className={fieldClass}
                        >
                            {statuses.map((status) => (
                                <option key={status.value} value={status.value}>
                                    {status.label}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField
                        label="Garansi Toko (hari)"
                        error={errors.warranty_days}
                        htmlFor="warranty_days"
                    >
                        <input
                            id="warranty_days"
                            type="number"
                            min={0}
                            max={365}
                            value={data.warranty_days}
                            onChange={(event) =>
                                setData('warranty_days', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <label className="flex items-center gap-2.5 text-sm text-ink sm:col-span-2">
                        <input
                            type="checkbox"
                            checked={data.is_featured}
                            onChange={(event) =>
                                setData('is_featured', event.target.checked)
                            }
                            className="h-4 w-4 accent-primary"
                        />
                        Tampilkan di Produk Unggulan halaman depan
                    </label>
                </Section>

                <Section
                    title="Hasil Inspeksi"
                    description="Centang hanya komponen yang sudah dites dan berfungsi normal. Hasil ini tampil di halaman produk."
                >
                    <fieldset className="sm:col-span-2">
                        <legend className="text-sm font-semibold text-ink">
                            Checklist QC
                        </legend>
                        <div className="mt-2 grid gap-2 sm:grid-cols-2">
                            {qcItems.map((item) => {
                                const checked = data.qc_checklist.includes(
                                    item.value,
                                );

                                return (
                                    <label
                                        key={item.value}
                                        className={
                                            checked
                                                ? 'flex cursor-pointer items-center gap-2.5 rounded-[12px] border border-primary bg-primary-tint px-3 py-2.5 text-sm font-semibold text-ink'
                                                : 'flex cursor-pointer items-center gap-2.5 rounded-[12px] border border-border-input bg-white px-3 py-2.5 text-sm text-ink'
                                        }
                                    >
                                        <input
                                            type="checkbox"
                                            checked={checked}
                                            onChange={(event) =>
                                                toggleQcItem(
                                                    item.value,
                                                    event.target.checked,
                                                )
                                            }
                                            className="h-4 w-4 accent-primary"
                                        />
                                        {item.label}
                                    </label>
                                );
                            })}
                        </div>
                        {errors.qc_checklist && (
                            <p className="mt-1 text-sm text-danger">
                                {errors.qc_checklist}
                            </p>
                        )}
                    </fieldset>

                    <FormField
                        label="True Tone"
                        error={errors.true_tone}
                        htmlFor="true_tone"
                    >
                        <select
                            id="true_tone"
                            value={data.true_tone}
                            onChange={(event) =>
                                setData('true_tone', event.target.value)
                            }
                            className={fieldClass}
                        >
                            {sensorStates.map((state) => (
                                <option key={state} value={state}>
                                    {state}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField
                        label="Face ID / Fingerprint"
                        error={errors.face_id}
                        htmlFor="face_id"
                    >
                        <select
                            id="face_id"
                            value={data.face_id}
                            onChange={(event) =>
                                setData('face_id', event.target.value)
                            }
                            className={fieldClass}
                        >
                            {sensorStates.map((state) => (
                                <option key={state} value={state}>
                                    {state}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField
                        label="Battery Health (%)"
                        error={errors.battery_health}
                        htmlFor="battery_health"
                    >
                        <input
                            id="battery_health"
                            type="number"
                            min={0}
                            max={100}
                            value={data.battery_health}
                            onChange={(event) =>
                                setData('battery_health', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Status iCloud / Akun"
                        error={errors.icloud_status}
                        htmlFor="icloud_status"
                    >
                        <input
                            id="icloud_status"
                            type="text"
                            value={data.icloud_status}
                            onChange={(event) =>
                                setData('icloud_status', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Region"
                        error={errors.region}
                        htmlFor="region"
                    >
                        <input
                            id="region"
                            type="text"
                            value={data.region}
                            onChange={(event) =>
                                setData('region', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Kondisi Fisik"
                        error={errors.physical_condition}
                        htmlFor="physical_condition"
                    >
                        <input
                            id="physical_condition"
                            type="text"
                            placeholder="Mulus, ada baret halus di frame"
                            value={data.physical_condition}
                            onChange={(event) =>
                                setData(
                                    'physical_condition',
                                    event.target.value,
                                )
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Kelengkapan"
                        error={errors.completeness}
                        htmlFor="completeness"
                    >
                        <input
                            id="completeness"
                            type="text"
                            value={data.completeness}
                            onChange={(event) =>
                                setData('completeness', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Riwayat Servis"
                        error={errors.service_history}
                        htmlFor="service_history"
                    >
                        <input
                            id="service_history"
                            type="text"
                            value={data.service_history}
                            onChange={(event) =>
                                setData('service_history', event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <div className="sm:col-span-2">
                        <FormField
                            label="Catatan QC"
                            error={errors.qc_notes}
                            htmlFor="qc_notes"
                        >
                            <textarea
                                id="qc_notes"
                                rows={3}
                                placeholder="Catatan untuk pembeli, misalnya minus kecil yang perlu diketahui."
                                value={data.qc_notes}
                                onChange={(event) =>
                                    setData('qc_notes', event.target.value)
                                }
                                className={fieldClass}
                            />
                        </FormField>
                    </div>

                    <label className="flex items-center gap-2.5 text-sm font-semibold text-ink sm:col-span-2">
                        <input
                            type="checkbox"
                            checked={data.qc_passed}
                            onChange={(event) =>
                                setData('qc_passed', event.target.checked)
                            }
                            className="h-4 w-4 accent-primary"
                        />
                        Unit dinyatakan lolos QC toko
                    </label>
                </Section>

                <Section
                    title="Foto Unit"
                    description={`Maksimal ${maxImages} foto kondisi asli. Foto pertama menjadi foto utama di katalog.`}
                >
                    <div className="sm:col-span-2">
                        <PhotoDropzone
                            id="images"
                            remaining={maxImages - photoCount}
                            busy={compressing}
                            onAdd={(files) => void addPhotos(files)}
                        />

                        {photoNotice && (
                            <p className="mt-2 text-sm text-danger">
                                {photoNotice}
                            </p>
                        )}

                        {photoError && (
                            <p className="mt-2 text-sm text-danger">
                                {photoError}
                            </p>
                        )}

                        {thumbnails.length > 0 && (
                            <ul className="mt-4 grid grid-cols-3 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                                {thumbnails.map((photo, position) => (
                                    <li
                                        key={photo.key}
                                        className="relative aspect-square overflow-hidden rounded-[12px] border border-border bg-photo-bg"
                                    >
                                        <img
                                            src={photo.src}
                                            alt={`Foto ${position + 1}`}
                                            className="h-full w-full object-cover"
                                        />
                                        {position === 0 && (
                                            <span className="absolute bottom-1 left-1 rounded-full bg-ink/80 px-2 py-0.5 text-[11px] font-semibold text-white">
                                                Utama
                                            </span>
                                        )}
                                        <button
                                            type="button"
                                            onClick={photo.remove}
                                            aria-label={`Hapus foto ${position + 1}`}
                                            className="absolute top-1 right-1 flex h-6 w-6 items-center justify-center rounded-full bg-white text-ink shadow transition hover:bg-danger hover:text-white"
                                        >
                                            <svg
                                                xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                strokeWidth={2.5}
                                                strokeLinecap="round"
                                                aria-hidden="true"
                                                className="h-3.5 w-3.5"
                                            >
                                                <path d="M6 6l12 12M18 6L6 18" />
                                            </svg>
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </Section>

                <div className="flex items-center gap-4">
                    <button
                        type="submit"
                        disabled={processing || compressing}
                        className="rounded-full bg-primary px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-primary-hover disabled:opacity-60"
                    >
                        {processing
                            ? 'Menyimpan...'
                            : isEdit
                              ? 'Simpan Perubahan'
                              : 'Simpan Unit'}
                    </button>
                    <Link
                        href={index.url()}
                        className="text-sm font-semibold text-muted hover:text-ink"
                    >
                        Batal
                    </Link>
                </div>
            </form>
        </AdminLayout>
    );
}

function Section({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <section className="rounded-[24px] border border-border bg-white p-5 sm:p-6">
            <h2 className="text-base font-semibold text-ink">{title}</h2>
            {description && (
                <p className="mt-1 text-sm text-muted">{description}</p>
            )}
            <div className="mt-4 grid gap-4 sm:grid-cols-2">{children}</div>
        </section>
    );
}
