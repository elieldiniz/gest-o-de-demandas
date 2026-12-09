import { InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes, useId } from 'react';

const ERROR_COLOR = '#C9353B';
const errorStyle = { borderColor: '#E5484D' };

export function FieldError({ children, id }: { children?: ReactNode; id?: string }) {
    if (!children) return null;

    return (
        <span id={id} role="alert" style={{ fontSize: 12, fontWeight: 400, color: ERROR_COLOR }}>
            {children}
        </span>
    );
}

interface FieldProps {
    label: string;
    error?: string;
    className?: string;
    style?: React.CSSProperties;
    children: (props: { id: string; 'aria-invalid': boolean; 'aria-describedby'?: string; style?: React.CSSProperties }) => ReactNode;
}

/** Rótulo (.f) + controle + mensagem de erro, com associação acessível. */
export function Field({ label, error, className = '', style, children }: FieldProps) {
    const id = useId();
    const errId = `${id}-err`;

    return (
        <label className={`f ${className}`.trim()} htmlFor={id} style={style}>
            {label}
            {children({ id, 'aria-invalid': !!error, 'aria-describedby': error ? errId : undefined, style: error ? errorStyle : undefined })}
            <FieldError id={errId}>{error}</FieldError>
        </label>
    );
}

type TextInputProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'onChange'> & {
    label: string;
    error?: string;
    onValueChange?: (value: string) => void;
    className?: string;
};

export function TextInput({ label, error, onValueChange, className, style, ...props }: TextInputProps) {
    return (
        <Field label={label} error={error} className={className}>
            {(a) => <input type="text" {...a} style={{ ...a.style, ...style }} onChange={(e) => onValueChange?.(e.target.value)} {...props} />}
        </Field>
    );
}

export function DateInput(props: Omit<TextInputProps, 'type'>) {
    return <TextInput {...props} type="date" />;
}

type TextAreaProps = Omit<TextareaHTMLAttributes<HTMLTextAreaElement>, 'onChange'> & {
    label: string;
    error?: string;
    onValueChange?: (value: string) => void;
    className?: string;
};

export function TextArea({ label, error, onValueChange, className, ...props }: TextAreaProps) {
    return (
        <Field label={label} error={error} className={className}>
            {(a) => <textarea {...a} onChange={(e) => onValueChange?.(e.target.value)} {...props} />}
        </Field>
    );
}

type SelectInputProps = Omit<SelectHTMLAttributes<HTMLSelectElement>, 'onChange'> & {
    label: string;
    error?: string;
    options: { value: string | number; label: string }[];
    onValueChange?: (value: string) => void;
    className?: string;
};

export function SelectInput({ label, error, options, onValueChange, className, ...props }: SelectInputProps) {
    return (
        <Field label={label} error={error} className={className}>
            {(a) => (
                <select {...a} onChange={(e) => onValueChange?.(e.target.value)} {...props}>
                    {options.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
            )}
        </Field>
    );
}

/** Select compacto de filtro (.sel). */
export function FilterSelect({
    label,
    value,
    onValueChange,
    placeholder,
    options,
    active,
}: {
    label: string;
    value: string;
    onValueChange: (value: string) => void;
    placeholder: string;
    options: { value: string | number; label: string }[];
    active?: boolean;
}) {
    return (
        <select
            className="sel"
            aria-label={label}
            value={value}
            onChange={(e) => onValueChange(e.target.value)}
            style={active ? { borderColor: '#818CF8', background: '#EEF2FF', color: '#3730A3' } : undefined}
        >
            <option value="">{placeholder}</option>
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </select>
    );
}
