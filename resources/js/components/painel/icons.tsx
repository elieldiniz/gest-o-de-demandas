import { SVGProps } from 'react';

type P = Omit<SVGProps<SVGSVGElement>, 'children'> & { size?: number };

function Svg({ size = 16, strokeWidth = 1.8, children, ...rest }: P & { children: React.ReactNode }) {
    return (
        <svg
            aria-hidden="true"
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={strokeWidth}
            strokeLinecap="round"
            strokeLinejoin="round"
            {...rest}
        >
            {children}
        </svg>
    );
}

export const UploadIcon = (p: P) => (
    <Svg {...p}>
        <path d="M12 15V3M7 8l5-5 5 5M4 15v4a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-4" />
    </Svg>
);
export const PlusIcon = (p: P) => (
    <Svg strokeWidth={2.2} {...p}>
        <path d="M12 5v14M5 12h14" />
    </Svg>
);
export const CloseIcon = (p: P) => (
    <Svg {...p}>
        <path d="M6 6l12 12M18 6L6 18" />
    </Svg>
);
export const EyeIcon = (p: P) => (
    <Svg {...p}>
        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
        <circle cx="12" cy="12" r="3" />
    </Svg>
);
export const PencilIcon = (p: P) => (
    <Svg {...p}>
        <path d="M4 20h4L19 9l-4-4L4 16v4z" />
    </Svg>
);
export const TrashIcon = (p: P) => (
    <Svg {...p}>
        <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
    </Svg>
);
export const SearchIcon = (p: P) => (
    <Svg {...p}>
        <circle cx="11" cy="11" r="7" />
        <path d="M20 20l-3.5-3.5" />
    </Svg>
);
export const TableIcon = (p: P) => (
    <Svg strokeWidth={1.7} {...p}>
        <rect x="3" y="4" width="18" height="16" rx="2" />
        <path d="M3 10h18M9 15h6" />
    </Svg>
);
export const CheckIcon = (p: P) => (
    <Svg strokeWidth={2.2} {...p}>
        <path d="M5 12l5 5 9-10" />
    </Svg>
);
export const AlertIcon = (p: P) => (
    <Svg {...p}>
        <path d="M12 8v5M12 17h.01" />
        <circle cx="12" cy="12" r="9" />
    </Svg>
);
export const MenuLinesIcon = (p: P) => (
    <Svg strokeWidth={2.4} {...p}>
        <path d="M4 6h16M4 12h10M4 18h6" />
    </Svg>
);
