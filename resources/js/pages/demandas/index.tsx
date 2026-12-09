import PainelLayout from '@/layouts/painel-layout';
import { Head } from '@inertiajs/react';

interface Props {
    lastImport: string | null;
}

export default function DemandasIndex({ lastImport }: Props) {
    return (
        <PainelLayout syncLabel={lastImport ? `Última importação: ${lastImport}` : 'Nenhuma importação ainda'}>
            <Head title="Demandas" />
            <div>
                <h1 style={{ margin: 0, fontSize: 26, lineHeight: 1.2, fontWeight: 600, letterSpacing: '-0.02em' }}>Demandas</h1>
                <p style={{ margin: '6px 0 0', fontSize: 14, color: '#64748B', lineHeight: 1.5 }}>
                    Acompanhe o volume, o andamento e os responsáveis de todas as demandas da equipe.
                </p>
            </div>
        </PainelLayout>
    );
}
