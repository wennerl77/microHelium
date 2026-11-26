import { registerHooks } from 'node:module';
import { readFileSync } from 'node:fs';
import { parse, compileScript, compileTemplate } from '@vue/compiler-sfc';
registerHooks({
    load(url, context, nextLoad) {
        if (!url.endsWith('.vue')) return nextLoad(url, context);
        const { descriptor } = parse(readFileSync(new URL(url), 'utf8'), { filename: url });
        if (descriptor.scriptSetup || !descriptor.template) {
            return { format: 'module', source: compileScript(descriptor, { id: url, inlineTemplate: true }).content, shortCircuit: true };
        }
        const script = compileScript(descriptor, { id: url });
        const tpl = compileTemplate({ source: descriptor.template.content, filename: url, id: url });
        const source = `${tpl.code.replace('export function render', 'function render')}\n${script.content.replace('export default {', 'export default { render,')}`;
        return { format: 'module', source, shortCircuit: true };
    },
});
