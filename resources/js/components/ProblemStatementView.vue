<script setup>
import { onBeforeUnmount, onMounted, watch } from 'vue';

const props = defineProps({
    html: { type: String, default: '' },
    css: { type: String, default: '' },
    fallback: { type: String, default: '' },
});

let styleSheet = null;

function detachStyleSheet() {
    if (!styleSheet || typeof document === 'undefined' || !Array.isArray(document.adoptedStyleSheets)) {
        return;
    }
    document.adoptedStyleSheets = document.adoptedStyleSheets.filter(sheet => sheet !== styleSheet);
}

function applyCss(cssText) {
    if (typeof document === 'undefined' || typeof CSSStyleSheet === 'undefined' || !Array.isArray(document.adoptedStyleSheets)) {
        return;
    }

    const trimmed = (cssText || '').trim();
    if (!trimmed) {
        detachStyleSheet();
        return;
    }

    try {
        if (!styleSheet) {
            styleSheet = new CSSStyleSheet();
        }
        if (typeof styleSheet.replaceSync === 'function') {
            styleSheet.replaceSync(trimmed);
        }
        if (!document.adoptedStyleSheets.includes(styleSheet)) {
            document.adoptedStyleSheets = [...document.adoptedStyleSheets, styleSheet];
        }
    } catch {
        // Ignora CSS inválido ou ambiente sem suporte completo a CSSStyleSheet.
    }
}

onMounted(() => applyCss(props.css));
watch(() => props.css, value => applyCss(value));
onBeforeUnmount(detachStyleSheet);
</script>

<template>
    <div v-if="html && html.trim()" class="problem-statement-html" v-html="html"></div>
    <div v-else-if="fallback && fallback.trim()" class="problem-statement-html whitespace-pre-wrap">{{ fallback }}</div>
</template>
