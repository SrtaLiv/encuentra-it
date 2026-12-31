import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import * as React from 'react';

import { cn } from '@/lib/utils';

const raised = 'border-2 active:translate-x-[3px] active:translate-y-[3px] active:shadow-none';

const buttonVariants = cva(
    'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl text-[15px] font-extrabold ring-offset-background transition-all focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            variant: {
                default: `${raised} border-primary bg-highlight text-highlight-foreground shadow-[3px_3px_0_var(--primary)] hover:brightness-95`,
                destructive: `${raised} border-destructive bg-destructive text-destructive-foreground shadow-[3px_3px_0_color-mix(in_srgb,var(--destructive),black_30%)]`,
                outline: `${raised} border-border bg-card text-foreground shadow-[3px_3px_0_var(--border)] hover:bg-accent`,
                secondary: `${raised} border-primary bg-primary text-primary-foreground shadow-[3px_3px_0_var(--highlight)] hover:brightness-110`,
                ghost: 'hover:bg-accent hover:text-accent-foreground',
                link: 'text-link underline underline-offset-4',
            },
            size: {
                default: 'h-11 px-5 py-2',
                sm: 'h-9 rounded-lg px-3 text-[13px]',
                lg: 'h-12 px-8',
                icon: 'h-10 w-10',
            },
        },
        defaultVariants: {
            variant: 'default',
            size: 'default',
        },
    },
);

export interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof buttonVariants> {
    asChild?: boolean;
}

const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(({ className, variant, size, asChild = false, ...props }, ref) => {
    const Comp = asChild ? Slot : 'button';
    return <Comp className={cn(buttonVariants({ variant, size, className }))} ref={ref} {...props} />;
});
Button.displayName = 'Button';

export { Button, buttonVariants };
