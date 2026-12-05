import AppLayout from '@/core/layouts/authenticated-layout';
import type { Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { StudyProgramForm } from '../../components/study-program-form';

export default function Create({ organizations, degrees }: { organizations: Option[]; degrees: Option[] }) {
    return (
        <AppLayout
            title="Tambah Program Studi"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Program Studi', href: `${ORGANIZATION_BASE}/study-programs` },
                { label: 'Tambah' },
            ]}
        >
            <StudyProgramForm organizations={organizations} degrees={degrees} />
        </AppLayout>
    );
}
