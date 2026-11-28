import { ref, watch } from "vue";
import type { ShallowRef } from "vue";
import { normalizeEditorHtml } from "./normalizeEditorHtml";

interface EditorValueApi {
  deselect: () => void;
  getHtml: () => string;
  isEmpty: () => boolean;
}

/** 分离编辑器内部输入与外部赋值，替换整篇正文前清除旧选区，避免 Slate 使用失效节点路径。 */
export function useEditorValue(
  getValue: () => string,
  editorRef: ShallowRef<EditorValueApi | undefined>,
  onChange: (value: string) => void
) {
  const valueHtml = ref(normalizeEditorHtml(getValue() || ""));

  watch(getValue, value => {
    const html = value || "";
    const editor = editorRef.value;
    // 用户输入的回显和编辑器规范化后的空段落无需再次 setHtml，否则会反复重建选区。
    if (html === valueHtml.value || (editor && (html === editor.getHtml() || (!html && editor.isEmpty())))) return;
    editor?.deselect();
    valueHtml.value = normalizeEditorHtml(html);
  });

  /** 输入只向外发送新值，不把父组件的同步回显重新当成一篇待加载的文档。 */
  function handleChange(html: string) {
    valueHtml.value = html;
    const value = editorRef.value?.isEmpty() ? "" : html;
    if (value !== getValue()) onChange(value);
  }

  return { valueHtml, handleChange };
}
