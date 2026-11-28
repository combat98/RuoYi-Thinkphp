/** 兼容旧版若依富文本：合并同格式相邻文本容器，避免 Slate 初始化时重复合并失效路径。 */
export function normalizeEditorHtml(html: string): string {
  if (!html || typeof document === "undefined") return html;
  const container = document.createElement("div");
  container.innerHTML = html;

  // 旧编辑器用 font 标签表示颜色，转换为等价 span，保留其中的链接和图片。
  container.querySelectorAll("font").forEach(font => {
    const span = document.createElement("span");
    for (const attribute of Array.from(font.attributes)) {
      if (!["color", "face", "size"].includes(attribute.name)) span.setAttribute(attribute.name, attribute.value);
    }
    if (font.color) span.style.color = font.color;
    if (font.face) span.style.fontFamily = font.face;
    if (font.size) {
      const sizes = ["xx-small", "x-small", "small", "medium", "large", "x-large", "xx-large"];
      const size = Number(font.size);
      if (Number.isInteger(size) && size >= 1 && size <= 7) span.style.fontSize = sizes[size - 1];
      else span.setAttribute("size", font.size);
    }
    span.append(...Array.from(font.childNodes));
    font.replaceWith(span);
  });

  // 浏览器将 #333 与 rgb(51, 51, 51) 规范化为同一种 CSS 表示后，才能安全识别同格式节点。
  container.querySelectorAll<HTMLElement>("span").forEach(span => {
    const style = span.style.cssText;
    if (style) span.setAttribute("style", style);
  });
  for (const span of Array.from(container.querySelectorAll("span")).reverse()) {
    let next = span.nextSibling;
    while (next instanceof HTMLElement && next.tagName === "SPAN" && span.cloneNode(false).isEqualNode(next.cloneNode(false))) {
      span.append(...Array.from(next.childNodes));
      next.remove();
      next = span.nextSibling;
    }
  }
  container.normalize();
  return container.innerHTML;
}
