import FormField, { fieldClass } from '@/components/form-field';
import type { AppleSeries, SelectOption } from '@/types';
import { useState } from 'react';

const SEPARATOR = ' · ';

type Identity = { brand_id: string; name: string; variant: string };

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
 * Brand, model, storage and color. An Apple unit is picked from the official
 * iPhone list (series, then model, then the storage sizes and colors that
 * model was sold in); other brands are typed in.
 */
export default function UnitIdentityFields({
    value,
    errors,
    brands,
    appleBrandIds,
    appleSeries,
    onChange,
}: {
    value: Identity;
    errors: Partial<Record<keyof Identity, string>>;
    brands: SelectOption[];
    appleBrandIds: number[];
    appleSeries: AppleSeries[];
    onChange: (changes: Partial<Identity>) => void;
}) {
    const isApple = appleBrandIds.includes(Number(value.brand_id));
    // Kept apart from the joined variant so either part can be filled first.
    const [[storage, color], setParts] = useState(() =>
        splitVariant(value.variant),
    );
    const [seriesName, setSeriesName] = useState(() =>
        seriesOf(appleSeries, value.name),
    );

    const series = appleSeries.find((group) => group.name === seriesName);
    const model = series?.models.find((item) => item.name === value.name);

    function changeBrand(brandId: string) {
        const switchesKind =
            appleBrandIds.includes(Number(brandId)) !== isApple;

        if (switchesKind) {
            setSeriesName('');
            setParts(['', '']);
            onChange({ brand_id: brandId, name: '', variant: '' });

            return;
        }

        onChange({ brand_id: brandId });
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
            <FormField label="Brand" error={errors.brand_id} htmlFor="brand_id">
                <select
                    id="brand_id"
                    value={value.brand_id}
                    onChange={(event) => changeBrand(event.target.value)}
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
                            placeholder="Galaxy S23 Ultra"
                            value={value.name}
                            onChange={(event) =>
                                onChange({ name: event.target.value })
                            }
                            className={fieldClass}
                        />
                    </FormField>

                    <FormField
                        label="Storage"
                        error={errors.variant}
                        htmlFor="storage"
                    >
                        <input
                            id="storage"
                            type="text"
                            placeholder="8 GB / 256 GB"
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
                            placeholder="Phantom Black"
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
