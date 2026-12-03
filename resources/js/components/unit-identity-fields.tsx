import FormField, { fieldClass } from '@/components/form-field';
import type { AppleSeries, SelectOption } from '@/types';
import { useState } from 'react';

const SEPARATOR = ' · ';

type Identity = {
    category: string;
    brand_id: string;
    name: string;
    variant: string;
};

/** What the typed-in fields ask for, by kind of device. */
const freeTextHints: Record<
    string,
    { model: string; sizeLabel: string; size: string; color: string }
> = {
    PHONE: {
        model: 'Galaxy S23 Ultra',
        sizeLabel: 'Storage',
        size: '8 GB / 256 GB',
        color: 'Phantom Black',
    },
    WATCH: {
        model: 'Apple Watch Series 9 GPS',
        sizeLabel: 'Ukuran',
        size: '45 mm',
        color: 'Midnight',
    },
    TABLET: {
        model: 'iPad Air (M2) Wi-Fi',
        sizeLabel: 'Storage',
        size: '128 GB',
        color: 'Space Gray',
    },
};

function splitVariant(variant: string): [string, string] {
    const at = variant.indexOf(SEPARATOR);

    return at === -1
        ? [variant, '']
        : [variant.slice(0, at), variant.slice(at + SEPARATOR.length)];
}

function joinVariant(storage: string, color: string): string {
    return [storage, color]
        .filter((part) => part.trim() !== '')
        .join(SEPARATOR);
}

function seriesOf(series: AppleSeries[], modelName: string): string {
    return (
        series.find((group) =>
            group.models.some((model) => model.name === modelName),
        )?.name ?? ''
    );
}

/**
 * Kind of device, brand, model, storage and color. An iPhone is picked from
 * the official list (series, then model, then the storage sizes and colors
 * that model was sold in); every other unit, Apple Watch and iPad included,
 * is typed in.
 */
export default function UnitIdentityFields({
    value,
    errors,
    categories,
    brands,
    appleBrandIds,
    appleSeries,
    onChange,
}: {
    value: Identity;
    errors: Partial<Record<keyof Identity, string>>;
    categories: SelectOption[];
    brands: SelectOption[];
    appleBrandIds: number[];
    appleSeries: AppleSeries[];
    onChange: (changes: Partial<Identity>) => void;
}) {
    const picksFromIphoneList = (category: string, brandId: string) =>
        category === 'PHONE' && appleBrandIds.includes(Number(brandId));
    const isApple = picksFromIphoneList(value.category, value.brand_id);
    const hints = freeTextHints[value.category] ?? freeTextHints.PHONE;
    // Kept apart from the joined variant so either part can be filled first.
    const [[storage, color], setParts] = useState(() =>
        splitVariant(value.variant),
    );
    const [seriesName, setSeriesName] = useState(() =>
        seriesOf(appleSeries, value.name),
    );

    const series = appleSeries.find((group) => group.name === seriesName);
    const model = series?.models.find((item) => item.name === value.name);

    /** Moving between the iPhone list and typed-in fields starts the model over. */
    function changeIdentity(changes: { category?: string; brand_id?: string }) {
        const next = { ...value, ...changes };
        const switchesKind =
            picksFromIphoneList(next.category, next.brand_id) !== isApple;

        if (switchesKind) {
            setSeriesName('');
            setParts(['', '']);
            onChange({ ...changes, name: '', variant: '' });

            return;
        }

        onChange(changes);
    }

    function changeSeries(name: string) {
        setSeriesName(name);

        const stillListed = appleSeries
            .find((group) => group.name === name)
            ?.models.some((item) => item.name === value.name);

        if (!stillListed) {
            setParts(['', '']);
            onChange({ name: '', variant: '' });
        }
    }

    function changeModel(name: string) {
        const picked = series?.models.find((item) => item.name === name);
        const keptStorage = picked?.storages.includes(storage) ? storage : '';
        const keptColor = picked?.colors.includes(color) ? color : '';

        setParts([keptStorage, keptColor]);
        onChange({ name, variant: joinVariant(keptStorage, keptColor) });
    }

    function changeStorage(next: string) {
        setParts([next, color]);
        onChange({ variant: joinVariant(next, color) });
    }

    function changeColor(next: string) {
        setParts([storage, next]);
        onChange({ variant: joinVariant(storage, next) });
    }

    const storedModelUnlisted =
        isApple &&
        value.name !== '' &&
        model === undefined &&
        seriesName === '';
    const storedColorUnlisted =
        isApple &&
        model !== undefined &&
        color !== '' &&
        !model.colors.includes(color);

    return (
        <>
            <FormField
                label="Jenis Perangkat"
                error={errors.category}
                htmlFor="category"
            >
                <select
                    id="category"
                    value={value.category}
                    onChange={(event) =>
                        changeIdentity({ category: event.target.value })
                    }
                    className={fieldClass}
                >
                    {categories.map((category) => (
                        <option key={category.value} value={category.value}>
                            {category.label}
                        </option>
                    ))}
                </select>
            </FormField>

            <FormField label="Brand" error={errors.brand_id} htmlFor="brand_id">
                <select
                    id="brand_id"
                    value={value.brand_id}
                    onChange={(event) =>
                        changeIdentity({ brand_id: event.target.value })
                    }
                    className={fieldClass}
                >
                    <option value="">Pilih brand</option>
                    {brands.map((brand) => (
                        <option key={brand.value} value={brand.value}>
                            {brand.label}
                        </option>
                    ))}
                </select>
            </FormField>

            {isApple ? (
                <>
                    <FormField
                        label="Seri"
                        htmlFor="apple_series"
                        hint={
                            storedModelUnlisted
                                ? `Model tersimpan "${value.name}" tidak ada di daftar resmi. Pilih ulang seri dan modelnya.`
                                : undefined
                        }
                    >
                        <select
                            id="apple_series"
                            value={seriesName}
                            onChange={(event) =>
                                changeSeries(event.target.value)
                            }
                            className={fieldClass}
                        >
                            <option value="">Pilih seri iPhone</option>
                            {appleSeries.map((group) => (
                                <option key={group.name} value={group.name}>
                                    {group.name}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField label="Model" error={errors.name} htmlFor="name">
                        <select
                            id="name"
                            value={model ? value.name : ''}
                            disabled={!series}
                            onChange={(event) =>
                                changeModel(event.target.value)
                            }
                            className={fieldClass}
                        >
                            <option value="">
                                {series ? 'Pilih model' : 'Pilih seri dulu'}
                            </option>
                            {series?.models.map((item) => (
                                <option key={item.name} value={item.name}>
                                    {item.name}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField
                        label="Storage"
                        error={errors.variant}
                        htmlFor="storage"
                    >
                        <select
                            id="storage"
                            value={
                                model?.storages.includes(storage) ? storage : ''
                            }
                            disabled={!model}
                            onChange={(event) =>
                                changeStorage(event.target.value)
                            }
                            className={fieldClass}
                        >
                            <option value="">
                                {model ? 'Pilih storage' : 'Pilih model dulu'}
                            </option>
                            {model?.storages.map((size) => (
                                <option key={size} value={size}>
                                    {size}
                                </option>
                            ))}
                        </select>
                    </FormField>

                    <FormField
                        label="Warna"
                        htmlFor="color"
                        hint={
                            storedColorUnlisted
                                ? `Warna tersimpan "${color}" bukan nama warna resmi Apple. Pilih ulang.`
                                : undefined
                        }
                    >
                        <select
                            id="color"
                            value={model?.colors.includes(color) ? color : ''}
                            disabled={!model}
                            onChange={(event) =>
                                changeColor(event.target.value)
                            }
                            className={fieldClass}
                        >
                            <option value="">
                                {model ? 'Pilih warna' : 'Pilih model dulu'}
                            </option>
                            {model?.colors.map((name) => (
                                <option key={name} value={name}>
                                    {name}
                                </option>
                            ))}
                        </select>
                    </FormField>
                </>
            ) : (
                <>
                    <FormField label="Model" error={errors.name} htmlFor="name">
                        <input
                            id="name"
                            type="text"
                            placeholder={hints.model}
                            value={value.name}
                            onChange={(event) =>
                                onChange({ name: event.target.value })
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label={hints.sizeLabel}
                        error={errors.variant}
                        htmlFor="storage"
                    >
                        <input
                            id="storage"
                            type="text"
                            placeholder={hints.size}
                            value={storage}
                            onChange={(event) =>
                                changeStorage(event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField label="Warna" htmlFor="color">
                        <input
                            id="color"
                            type="text"
                            placeholder={hints.color}
                            value={color}
                            onChange={(event) =>
                                changeColor(event.target.value)
                            }
                            className={fieldClass}
                        />
                    </FormField>
                </>
            )}
        </>
    );
}
