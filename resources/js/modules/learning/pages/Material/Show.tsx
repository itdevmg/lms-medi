import { Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { Button } from '@/core/components/ui/button';
import AppLayout from '@/core/layouts/authenticated-layout';
import { MaterialViewer } from '../../components/material-viewer';
import { PublishedBadge } from '../../components/published-badge';
import type { MaterialDetail } from '../../types';

export default function Show({ material, can_manage }: { material: MaterialDetail; can_manage: boolean }) {
    return (
        <AppLayout
            title={material.title}
            breadcrumbs={[{ label: 'Learning' }, { label: material.lesson_title, href: `/learning/lessons/${material.lesson_id}` }, { label: material.title }]}
        >
            <div className="max-w-3xl space-y-4">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <div className="flex items-center gap-2">
                            <h1 className="text-lg font-semibold tracking-tight">{material.title}</h1>
                            {can_manage && <PublishedBadge published={material.is_published} />}
                        </div>
                        <p className="text-sm text-muted-foreground">{material.module_title} · {material.type_label}</p>
                    </div>
                    {can_manage && (
                        <Button variant="outline" render={<Link href={`/learning/materials/${material.id}/edit`} />}>
                            <Pencil data-icon="inline-start" />
                            Ubah
                        </Button>
                    )}
                </div>
                <div className="rounded-lg border bg-card p-4">
                    <MaterialViewer material={material} />
                </div>
            </div>
        </AppLayout>
    );
}
