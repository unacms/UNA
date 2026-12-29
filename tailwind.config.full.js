// A colour scale read from variables, as tailwind.config.js (keep the two together).
const GRAY_STEPS = [50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950];
const BLUE_STEPS = GRAY_STEPS;
const roleScale = (prefix, steps) => Object.fromEntries(steps.map((step) => [step, `rgb(var(--bx-${prefix}-${step}) / <alpha-value>)`]));

module.exports = {
  future: {
    hoverOnlyWhenSupported: true, // hover: utilities only on devices with a hover pointer, so a tap never leaves a stuck hover state
  },
  content: [
    './inc/js/*.js',
    './inc/js/classes/*.js',

    './modules/base/**/js/*.js',
    './modules/base/**/template/*.html',

    './modules/boonex/**/js/*.js',
    './modules/boonex/**/template/*.html',

    './modules/boonex/**/data/template/**/*.html',

    './studio/template/*.html',
    './studio/template/scripts/*.php',
    './studio/template/scripts_templ/*.php',

    './template/*.html',
    './template/scripts/*.php',
    './template/scripts_templ/*.php',

    './src/**/*.{ts,tsx}'
  ],
  safelist: [
    // The wildcard covers base utilities only. Keep the variants used in server-rendered markup too.
    ...require('./tailwind.config.js').safelist,
    {
      pattern: /.*/
    }
  ],
  darkMode: 'class', // false or 'media' or 'class'
  theme: {
    // Corner radii: Tailwind's own steps, each a variable from template/css/tailwind.css (--bx-radius-*), which is the
    // step's default size times the site's scale (Studio > Designer > Settings > Corners: none, small, large; and the
    // smooth corners' multiplier). So rounded-lg is 8px, rounded-2xl 16px and rounded-3xl 24px by default and all of
    // them follow the setting. rounded-full is not on the scale: a pill or a circle stays one.
    borderRadius: {
        'none': '0px',
        'sm': 'var(--bx-radius-sm)',
        DEFAULT: 'var(--bx-radius)',
        'md': 'var(--bx-radius-md)',
        'lg': 'var(--bx-radius-lg)',
        'xl': 'var(--bx-radius-xl)',
        '2xl': 'var(--bx-radius-2xl)',
        '3xl': 'var(--bx-radius-3xl)',
        'full': '9999px',
    },
    fontFamily: {
        'inter': ['ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', '"Helvetica Neue"', 'Arial', '"Noto Sans"', 'sans-serif', '"Apple Color Emoji"', '"Segoe UI Emoji"', '"Segoe UI Symbol"', '"Noto Color Emoji"'],
    },
    extend: {
        // Role colours that Increase contrast moves (template/css/tailwind.css), as tailwind.config.js.
        textColor: { gray: roleScale('text-gray', GRAY_STEPS), blue: roleScale('text-blue', BLUE_STEPS) },
        placeholderColor: { gray: roleScale('placeholder-gray', GRAY_STEPS) },
        borderColor: { gray: roleScale('border-gray', GRAY_STEPS) },
        divideColor: { gray: roleScale('border-gray', GRAY_STEPS) },
        ringColor: { blue: roleScale('ring-blue', BLUE_STEPS) },
        // Focus outlines follow the ring colour too: the accent, a step further with more contrast.
        outlineColor: { blue: roleScale('ring-blue', BLUE_STEPS) },
        // UNA's gray is NEO's neutral scale (--neutral-* in neo/packages/app/design/styles/palette.css:
        // Tailwind zinc with a cooler 50 and 950), so the site, Studio and the NEO app share one set of grays.
        colors: {
            gray: {
                50: '#fafafc',
                100: '#f4f4f5',
                200: '#e4e4e7',
                300: '#d4d4d8',
                400: '#a1a1aa',
                500: '#71717a',
                600: '#52525b',
                700: '#3f3f46',
                800: '#27272a',
                900: '#18181b',
                950: '#0a0a0c',
            },
            // UNA's blue is the site's accent: Tailwind blue by default (template/css/tailwind.css), one of the
            // presets of Studio > Designer > Settings > Accent color otherwise (BxDolDesigns::getAccentPresets), the
            // same scale NEO's --accent-* gets. So links, primary buttons, switches and focus rings follow it.
            blue: {
                50: 'rgb(var(--bx-accent-50) / <alpha-value>)',
                100: 'rgb(var(--bx-accent-100) / <alpha-value>)',
                200: 'rgb(var(--bx-accent-200) / <alpha-value>)',
                300: 'rgb(var(--bx-accent-300) / <alpha-value>)',
                400: 'rgb(var(--bx-accent-400) / <alpha-value>)',
                500: 'rgb(var(--bx-accent-500) / <alpha-value>)',
                600: 'rgb(var(--bx-accent-600) / <alpha-value>)',
                700: 'rgb(var(--bx-accent-700) / <alpha-value>)',
                800: 'rgb(var(--bx-accent-800) / <alpha-value>)',
                900: 'rgb(var(--bx-accent-900) / <alpha-value>)',
                950: 'rgb(var(--bx-accent-950) / <alpha-value>)',
            },
        },
        width: {
            '21': '5.25rem',
            '46': '11.5rem',
            '50': '12.5rem',
            '112': '28rem',
            '128': '32rem',
            '144': '36rem',
            '1/10': '10%',
            '2/10': '20%',
            '3/10': '30%',
            '4/10': '40%',
            '5/10': '50%',
            '6/10': '60%',
            '7/10': '70%',
            '8/10': '80%',
            '9/10': '90%'
        },
        minWidth: {
            4: '1rem',
            6: '1.5rem',
            48: '12rem',
            88: '22rem'
        },
        maxWidth: {
            32: '8rem',
        },
        height: {
            46: '11.5rem',
            50: '12.5rem',
            112: '28rem',
            128: '32rem',
            144: '36rem'
        },
        maxHeight: {
            128: '32rem',
        },
        lineHeight: {
            11: '2.75rem',
            12: '3rem',
            13: '3.25rem',
            14: '3.5rem',
            15: '3.75rem',
            16: '4rem',
        },
        zIndex: {
            1: 1,
            2: 2,
            3: 3,
            4: 4,
            5: 5,
        },
        flex: {
            2: '2 2 0%',
        },
        translate: {
            '5/4': '125%',
        },
        animation: {
          goo: "goo 8s infinite",
        },
        aspectRatio: {
          auto: 'auto',
          square: '1 / 1',
          video: '16 / 9',
          portrait: '9 / 16',
          1: '1',
          2: '2',
          3: '3',
          4: '4',
          5: '5',
          6: '6',
          7: '7',
          8: '8',
          9: '9',
          10: '10',
          11: '11',
          12: '12',
          13: '13',
          14: '14',
          15: '15',
          16: '16',
        },
        keyframes: {
          goo: {
            "0%": {
              transform: "translate(0px, 0px) scale(1)",
            },
            "33%": {
              transform: "translate(30px, -50px) scale(1.2)",
            },
            "66%": {
              transform: "translate(-20px, 20px) scale(0.8)",
            },
            "100%": {
              transform: "translate(0px, 0px) scale(1)",
            },
          },
        },
    },
  },
  variants: {
    aspectRatio: ['responsive', 'hover']
  },
  corePlugins: {
    aspectRatio: true,
  },
  plugins: [
    // A pill or a circle keeps round corners where the page's corners are smooth (corner-shape, tailwind.css).
    function ({ addUtilities }) { addUtilities({ '.rounded-full': { 'corner-shape': 'round' } }); },
    require('@tailwindcss/typography'),
    require('@tailwindcss/aspect-ratio'),
    require('@tailwindcss/container-queries'),
    require('./tailwind.smooth-shadow.js'),
  ],
}
