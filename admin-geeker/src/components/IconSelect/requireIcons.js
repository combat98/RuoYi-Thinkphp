let icons = [];
const modules = import.meta.glob("./../../assets/icons/ruoyi/*.svg");
for (const path in modules) {
  const p = path.split("assets/icons/ruoyi/")[1].split(".svg")[0];
  icons.push(p);
}

export default icons;
