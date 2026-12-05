import AppLayout from '@/core/layouts/authenticated-layout';
import type { EditProps, Option } from '@/types/crud';
import { ORGANIZATION_BASE } from '../../components/organization-tabs';
import { StudyProgramForm } from '../../components/study-program-form';
import type { StudyProgram } from '../../types';

export default function Edit({ item, organizations, degrees }: EditProps<StudyProgram, { organizations: Option[]; degrees: Option[] }>) {
    return (
        <AppLayout
            title="Ubah Program Studi"
            breadcrumbs={[
                { label: 'Organization' },
                { label: 'Program Studi', href: `${ORGANIZATION_BASE}/study-programs` },
                { label: 'Ubah' },
            ]}
        >
            <StudyProgramForm key={item.id} item={item} organizations={organizations} degrees={degrees} />
        </AppLayout>
    );
}
