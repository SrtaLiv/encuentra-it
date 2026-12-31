import { SVGAttributes } from 'react';

// isotype: a single-storey "a" with the accent leaning forward
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <g fill="none" stroke="currentColor" strokeWidth="3" strokeLinecap="round">
                <circle cx="10.5" cy="15.5" r="5" />
                <path d="M17.5 10.5v10" />
                <path d="M11.5 6.5 16 2.5" />
            </g>
        </svg>
    );
}
