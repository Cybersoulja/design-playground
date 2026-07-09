# Design Playground — Documentation

A zero-dependency, single-file interactive tool for exploring and tuning UI card component styles. Adjust controls, see the live result, and copy a ready-made prompt describing the exact design.

---

## Usage

Open `design-playground.html` directly in any modern browser. No build step, server, or dependencies required.

```
open design-playground.html
```

---

## Interface

### Header — Presets
Five named presets apply a full set of curated values at once:

| Preset | Character |
|--------|-----------|
| **Minimal** | No image, no shadow, thin border, light weight — clean editorial feel |
| **Elevated** | Deep shadow, large radius, image — material-style depth |
| **Bold** | Saturated background, extrabold type, accent-tint hover — high contrast |
| **Soft** | Light pastel background, serif font, generous radius — friendly/editorial |
| **Sharp** | Monochrome, square corners, condensed font — brutalist/terminal |

### Left Panel — Controls

#### Spacing
| Control | Range | Effect |
|---------|-------|--------|
| Padding | 8–48px | Inner card padding |
| Width | 200–520px | Card width |
| Gap (inner) | 4–32px | Space between card body elements |
| Show image | toggle | Shows/hides the 16:9 hero image |

#### Color
| Control | Range | Effect |
|---------|-------|--------|
| Background hue | 0–360° | Card background hue (HSL) |
| Lightness | 5–98% | Background lightness — dark vs light card |
| Saturation | 0–100% | Background saturation — neutral vs vivid |
| Accent hue | 0–360° | Tag, action button, and link accent color |
| Text lightness | 5–98% | Primary text lightness (relative to bg hue) |

All colors are derived from HSL so hue, saturation, and lightness compose predictably.

#### Typography
| Control | Options | Effect |
|---------|---------|--------|
| Base size | 11–20px | Body and description font size |
| Title weight | 300–800 | Card title `font-weight` |
| Font family | 5 options | System sans / Georgia / Courier / Arial Narrow / Impact |

Title font size is automatically scaled to `base × 1.25`.

#### Shadow & Border
- **Box shadow** — toggle with sub-controls for Y offset (0–40px), blur (0–60px), and opacity (0–0.6)
- **Border** — toggle with sub-controls for width (1–4px) and opacity (0.05–1.0)
- Both can be active simultaneously

#### Interaction
| Control | Effect |
|---------|--------|
| Hover lift | `translateY(-3px)` on hover |
| Hover shadow deepen | Increases shadow Y and blur on hover (only applies when shadow is on) |
| Hover accent tint | Shifts card background toward accent hue on hover |

### Right Panel — Preview
The card renders live with all applied styles. Three background contexts:
- **Light** — `#f0f0f5` with dot grid
- **Dark** — `#0a0a10` with dot grid (default)
- **Mid** — `#1e1e28` with dot grid

### Bottom Bar — Generated Prompt
Outputs a natural-language description of every setting that differs from the default. Use this to paste into Claude, Cursor, or any LLM to reproduce the style in real code.

**Example output:**
```
Update the card to use very rounded corners (border-radius: 24px), generous padding (28px),
light purple background (hsl(280, 25%, 90%)), pink accent color, Georgia typeface,
a subtle shadow (0 2px 20px), and lift on hover (translateY(-3px)).
```

---

## Code Architecture

Single HTML file with three logical sections:

```
design-playground.html
├── <style>          CSS variables, layout, controls, preview card
├── <body>           Header, controls panel, preview area, prompt bar
└── <script>
    ├── DEFAULTS     Baseline values for all controls
    ├── state        Current live values (copy of DEFAULTS at start)
    ├── PRESETS      Five named preset objects
    ├── renderPreview()   Applies state → DOM styles on the card
    ├── updatePrompt()    Diffs state vs DEFAULTS → generates prompt text
    ├── bindRange/Toggle/Select()   Wires input events → state → updateAll()
    └── applyPreset()     Merges preset → state, syncs all inputs, re-renders
```

**Key design decisions:**
- All colors computed from HSL triples, never hardcoded hex
- `renderPreview()` and `updatePrompt()` are pure functions of `state` — no hidden side effects
- Hover styles are injected into a `<style id="hover-style">` tag so CSS `:hover` works without JS mouse events
- Prompt generation diffs against `DEFAULTS` so unchanged controls are silent

---

## Next Steps

These are concrete improvements that would increase the tool's immediate utility:

1. **Export CSS snippet** — add a second output tab that renders the exact CSS block (not just a natural-language prompt) ready to paste into a stylesheet
2. **Share via URL** — encode `state` into a query string so a URL fully reproduces a configuration; enables bookmarking and sharing
3. **Reset to defaults button** — one-click to restore `DEFAULTS` without refreshing the page
4. **Keyboard shortcuts** — arrow keys to nudge active slider, `R` to reset, `C` to copy prompt
5. **Multiple preview contexts at once** — split the preview area into two columns (e.g. dark + light) so contrast across backgrounds is visible simultaneously
6. **Save/load named configurations** — persist named states to `localStorage` so users can build a personal library of design tokens

---

## Potential Features

Larger additions worth exploring:

### More Component Types
Extend the playground beyond the card to support additional components:
- **Button** — variants (solid, outline, ghost), size, icon position, loading state
- **Input field** — label, placeholder, validation states (error/success)
- **Badge / Tag** — color, shape, icon support
- **Modal** — overlay, size, close behavior

A component selector in the header would switch the preview and controls panel.

### Design Token Export
Instead of (or alongside) a natural-language prompt, generate:
- CSS custom properties (`:root { --card-radius: 12px; ... }`)
- Tailwind config object
- JSON design token format (Style Dictionary compatible)
- Figma variables-compatible JSON

### Dark/Light Mode Parity Preview
Show two cards side by side with the same spacing/type settings but automatically derived dark and light color variants, letting the user validate both themes at once.

### Animation Controls
Add a section for micro-interactions:
- Transition duration and easing curve for hover effects
- Entrance animation (fade-up, scale-in) with timing controls
- Preview plays the animation on click

### Typography Scale
Replace the single "base size" slider with a full type scale editor:
- Scale ratio (1.125 Minor Second → 1.618 Golden Ratio)
- Preview shows all levels (caption, body, subtitle, title, display)
- Outputs a complete `font-size` token set

### Gradient & Texture Controls
Expand the background beyond flat HSL color:
- Linear/radial gradient with two hue stops
- Noise overlay opacity (SVG filter)
- Glassmorphism mode (backdrop-filter blur + translucent background)

### Responsive Preview
Add a device-width toggle (mobile / tablet / desktop) that constrains the preview area width, so card proportions at different breakpoints are visible without leaving the tool.

### AI Integration
Add a text prompt input at the top: paste a description, hit Enter, and the tool parses it to set all matching control values — the reverse of the current prompt-generation flow. Could use a small local model via WebLLM or an API call.
