{{--
    Konfigurasi Tailwind CSS bersama — Crisp Light Linear-Style.
--}}
<script>
    tailwind.config = {
        darkMode: "class",
        theme: {
            extend: {
                spacing: {
                    'space-2xs': '0.25rem',
                    'space-xs':  '0.5rem',
                    'space-sm':  '0.75rem',
                    'space-md':  '1rem',
                    'space-lg':  '1.5rem',
                    'space-xl':  '2rem',
                    'space-2xl': '3rem',
                },
                colors: {
                    // Crisp Neutral & Linear Accent Tokens
                    "surface":                    "#fafafa",
                    "background":                 "#fafafa",
                    "surface-bright":             "#ffffff",
                    "surface-container-lowest":   "#ffffff",
                    "surface-container-low":      "#f4f4f5",
                    "surface-container":          "#f4f4f5",
                    "surface-container-high":     "#e4e4e7",
                    "surface-container-highest":  "#d4d4d8",
                    "surface-dim":                "#e4e4e7",
                    "surface-variant":            "#f4f4f5",
                    "surface-tint":               "#2563eb",

                    "on-surface":                 "#09090b",
                    "on-background":              "#09090b",
                    "on-surface-variant":         "#52525b",
                    "outline":                    "#71717a",
                    "outline-variant":            "#e4e4e7",

                    "primary":                    "#18181b",
                    "primary-container":          "#18181b",
                    "on-primary":                 "#ffffff",
                    "on-primary-container":       "#ffffff",
                    "primary-fixed":              "#dbeafe",
                    "primary-fixed-dim":          "#93c5fd",
                    "on-primary-fixed":           "#172554",
                    "on-primary-fixed-variant":   "#1d4ed8",

                    "secondary":                  "#2563eb",
                    "secondary-container":        "#eff6ff",
                    "on-secondary":               "#ffffff",
                    "on-secondary-container":     "#1d4ed8",
                    "secondary-fixed":            "#dbeafe",
                    "secondary-fixed-dim":        "#93c5fd",
                    "on-secondary-fixed":         "#1e3a8a",
                    "on-secondary-fixed-variant": "#1d4ed8",

                    "tertiary":                   "#059669",
                    "tertiary-container":         "#ecfdf5",
                    "on-tertiary":                "#ffffff",
                    "on-tertiary-container":      "#065f46",
                    "tertiary-fixed":             "#d1fae5",
                    "tertiary-fixed-dim":         "#6ee7b7",
                    "on-tertiary-fixed":          "#064e3b",
                    "on-tertiary-fixed-variant":  "#047857",

                    "error":                      "#dc2626",
                    "error-container":            "#fef2f2",
                    "on-error":                   "#ffffff",
                    "on-error-container":         "#991b1b",

                    "inverse-surface":            "#18181b",
                    "inverse-on-surface":         "#fafafa",
                    "inverse-primary":            "#60a5fa",
                },
                fontFamily: {
                    "headline-md":  ["Geist", "sans-serif"],
                    "display-hero": ["Geist", "sans-serif"],
                    "headline-xl":  ["Geist", "sans-serif"],
                    "headline-lg":  ["Geist", "sans-serif"],
                    "body-md":      ["Geist", "sans-serif"],
                    "body-sm":      ["Geist", "sans-serif"],
                    "body-lg":      ["Geist", "sans-serif"],
                    "code-editor":  ["JetBrains Mono", "monospace"],
                    "label-badge":  ["JetBrains Mono", "monospace"],
                    "code-inline":  ["JetBrains Mono", "monospace"],
                    "title-sm":     ["Geist", "sans-serif"],
                },
                fontSize: {
                    "headline-md":  ["18px", { lineHeight: "26px", letterSpacing: "-0.02em",  fontWeight: "600" }],
                    "display-hero": ["44px", { lineHeight: "52px", letterSpacing: "-0.03em",  fontWeight: "700" }],
                    "headline-xl":  ["32px", { lineHeight: "40px", letterSpacing: "-0.025em", fontWeight: "600" }],
                    "headline-lg":  ["22px", { lineHeight: "30px", letterSpacing: "-0.02em",  fontWeight: "600" }],
                    "body-md":      ["14px", { lineHeight: "21px", letterSpacing: "-0.005em", fontWeight: "400" }],
                    "body-sm":      ["12px", { lineHeight: "18px", letterSpacing: "0em",      fontWeight: "400" }],
                    "body-lg":      ["16px", { lineHeight: "26px", letterSpacing: "-0.01em",  fontWeight: "400" }],
                    "code-editor":  ["13px", { lineHeight: "22px", letterSpacing: "0em",      fontWeight: "400" }],
                    "label-badge":  ["11px", { lineHeight: "14px", letterSpacing: "0.03em",   fontWeight: "500" }],
                    "code-inline":  ["12px", { lineHeight: "16px", letterSpacing: "-0.01em",  fontWeight: "500" }],
                    "title-sm":     ["15px", { lineHeight: "22px", letterSpacing: "-0.01em",  fontWeight: "600" }],
                },
            }
        }
    }
</script>