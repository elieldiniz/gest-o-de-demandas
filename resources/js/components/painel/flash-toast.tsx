import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { useToast } from './toast';

/** Exibe o toast enviado pelo servidor via flash (precisa estar dentro do ToastProvider). */
export function FlashToast() {
    const toast = useToast();
    const flash = usePage<{ flash?: { toast?: { title: string; message?: string } | null } }>().props.flash?.toast;

    useEffect(() => {
        if (flash) toast.success(flash.title, flash.message);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [flash]);

    return null;
}
