import { ButtonHTMLAttributes } from 'react';

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: 'primary' | 'secondary';
};

/** Botões do design: .btn1 (primário, índigo) e .btn2 (secundário, borda). */
export function Button({ variant = 'primary', type = 'button', className = '', ...props }: ButtonProps) {
    return <button type={type} className={`${variant === 'primary' ? 'btn1' : 'btn2'} ${className}`.trim()} {...props} />;
}

/** Botão de ícone (.ib) com rótulo acessível obrigatório. */
export function IconButton({
    label,
    type = 'button',
    className = '',
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { label: string }) {
    return <button type={type} aria-label={label} title={label} className={`ib ${className}`.trim()} {...props} />;
}
