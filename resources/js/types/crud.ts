import type { Paginated } from '@/core/components/table/data-table-pagination';

export interface Option {
    value: string;
    label: string;
}

/** Opsi cabang beserta organisasinya (untuk memfilter dropdown bertingkat). */
export interface BranchOption extends Option {
    organization_id: string;
}

export type Filters = Record<string, string | undefined>;

/** Props halaman Index master: data ber-paginasi, filter aktif, dan opsi dropdown dari server. */
export type IndexProps<T, Extra = object> = { items: Paginated<T>; filters: Filters } & Extra;

/** Props halaman Edit master. */
export type EditProps<T, Extra = object> = { item: T } & Extra;
