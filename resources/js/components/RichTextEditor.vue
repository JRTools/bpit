<script lang="ts">
import tinymce from 'tinymce';
import 'tinymce/icons/default';
import 'tinymce/models/dom/model';
import 'tinymce/themes/silver';
import 'tinymce/plugins/lists';
import 'tinymce/plugins/link';
import 'tinymce/plugins/table';
import 'tinymce/skins/ui/oxide/skin.css';
import contentStyle from 'tinymce/skins/content/default/content.css?inline';
import contentUiStyle from 'tinymce/skins/ui/oxide/content.css?inline';
import type { Editor as TinyEditor } from 'tinymce';

type BlockOption = { label: string; add: () => void };
const menus = new WeakMap<TinyEditor, () => BlockOption[]>();

tinymce.PluginManager.add('bpitblocks', editor => {
    editor.ui.registry.addMenuButton('bpitblocks', {
        text: 'Baustein einfügen',
        fetch: callback => callback((menus.get(editor)?.() ?? []).map(option => ({
            type: 'menuitem',
            text: option.label,
            onAction: option.add,
        }))),
    });
});
</script>

<script setup lang="ts">
import Editor from '@tinymce/tinymce-vue';
import { computed } from 'vue';

const props = defineProps<{ label: string; options?: BlockOption[] }>();
const model = defineModel<string>({ required: true });
const emit = defineEmits<{ text: [value: string] }>();

let instance: TinyEditor | undefined;

const config = computed(() => ({
    height: 260,
    menubar: false,
    branding: false,
    promotion: false,
    skin: false as const,
    content_css: false as const,
    content_style: contentStyle + contentUiStyle,
    plugins: props.options ? 'lists link table bpitblocks' : 'lists link table',
    toolbar: 'blocks | bold italic | bullist numlist | link table | undo redo' + (props.options ? ' | bpitblocks' : ''),
    block_formats: 'Absatz=p;Überschrift 2=h2;Überschrift 3=h3;Überschrift 4=h4;Zitat=blockquote;Codeblock=pre',
    valid_elements: 'p,br,h2,h3,h4,strong,em,ul,ol,li,blockquote,pre,code,table,caption,thead,tbody,tfoot,tr,th[colspan|rowspan|scope],td[colspan|rowspan],a[href|title]',
    link_target_list: false as const,
    table_style_by_css: false,
    table_advtab: false,
    table_row_advtab: false,
    table_cell_advtab: false,
    elementpath: false,
    convert_urls: false,
    setup(editor: TinyEditor) {
        instance = editor;
        menus.set(editor, () => props.options ?? []);
    },
}));

function update(html: string) {
    model.value = html;
    emit('text', instance?.getContent({ format: 'text' }).trim() ?? '');
}
</script>

<template>
    <Editor
        :model-value="model"
        :init="{ ...config, iframe_aria_text: label }"
        license-key="gpl"
        model-events="change input undo redo"
        @update:model-value="update"
    />
</template>
