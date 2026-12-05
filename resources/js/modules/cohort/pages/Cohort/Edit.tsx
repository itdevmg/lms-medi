import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, EditProps, Option } from '@/types/crud';
import { CohortForm } from '../../components/cohort-form';
import type { Cohort } from '../../types';

export default function Edit({ item, programs, branches }: EditProps<Cohort, { programs: (Option & { organization_id: string })[]; branches: BranchOption[] }>) {
    return (
        <AppLayout title="Ubah Rombongan" breadcrumbs={[{ label: 'Rombongan', href: '/admin/cohorts' }, { label: item.name }]}>
            <CohortForm item={item} programs={programs} branches={branches} />
        </AppLayout>
    );
}
