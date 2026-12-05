import { ResourceForm } from '@/core/components/form/resource-form';
import type { BranchOption, Option } from '@/types/crud';
import type { Cohort } from '../types';

const BASE = '/admin/cohorts';
type ProgramOption = Option & { organization_id: string };

export function CohortForm({ item, programs, branches }: { item?: Cohort; programs: ProgramOption[]; branches: BranchOption[] }) {
    return (
        <ResourceForm
            initial={{ study_program_id: item?.study_program_id ?? '', cohort_year: item?.cohort_year ?? String(new Date().getFullYear()), branch_id: item?.branch_id ?? '', name: item?.name ?? '' }}
            fields={(d) => {
                const organization = programs.find((p) => p.value === d.study_program_id)?.organization_id;

                return [
                    { name: 'study_program_id', label: 'Program studi', type: 'select', options: programs, resets: ['branch_id'] },
                    { name: 'cohort_year', label: 'Angkatan (tahun)', type: 'number' },
                    { name: 'branch_id', label: 'Cabang', type: 'select', options: branches.filter((b) => b.organization_id === organization), hidden: !organization },
                    { name: 'name', label: 'Nama rombongan (opsional)', type: 'text', hint: 'Kosongkan untuk nama otomatis: program + angkatan + cabang.' },
                ];
            }}
            action={item ? `${BASE}/${item.id}` : BASE}
            method={item ? 'put' : 'post'}
            backHref={BASE}
            submitLabel={item ? 'Simpan Perubahan' : 'Tambah Rombongan'}
        />
    );
}
