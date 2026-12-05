import AppLayout from '@/core/layouts/authenticated-layout';
import type { BranchOption, Option } from '@/types/crud';
import { CohortForm } from '../../components/cohort-form';

export default function Create({ programs, branches }: { programs: (Option & { organization_id: string })[]; branches: BranchOption[] }) {
    return (
        <AppLayout title="Tambah Rombongan" breadcrumbs={[{ label: 'Rombongan', href: '/admin/cohorts' }, { label: 'Tambah' }]}>
            <CohortForm programs={programs} branches={branches} />
        </AppLayout>
    );
}
