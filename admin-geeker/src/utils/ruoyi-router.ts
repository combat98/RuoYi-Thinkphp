/** 若依后端 /getRouters 的路由契约。 */
export interface RuoYiRoute {
  path: string;
  name?: string;
  component?: string;
  redirect?: string;
  hidden?: boolean;
  alwaysShow?: boolean;
  query?: string;
  meta?: { title?: string; icon?: string; link?: string; noCache?: boolean; activeMenu?: string };
  children?: RuoYiRoute[];
}

/** 只允许 HTTP 外链，拒绝把任意协议写入导航或 iframe。 */
export function isExternalLink(path: string) {
  return /^https?:\/\//i.test(path);
}

/** 后端可能存若依短名或 Geeker Element 图标名；导航统一落到已注册的 Element 组件名。 */
export function resolveMenuIcon(icon?: string) {
  if (!icon)
    return "Menu";
  // Element Plus 组件名为 PascalCase，新选型直接透传
  if (/^[A-Z][A-Za-z0-9]+$/.test(icon))
    return icon;

  const icons: Record<string, string> = {
    system: "Tools",
    monitor: "Monitor",
    tool: "Management",
    user: "User",
    peoples: "UserFilled",
    "tree-table": "Menu",
    tree: "Share",
    post: "Postcard",
    dict: "Collection",
    edit: "EditPen",
    message: "ChatDotRound",
    log: "Document",
    online: "Connection",
    job: "Timer",
    druid: "Coin",
    server: "Cpu",
    redis: "Coin",
    "redis-list": "List",
    swagger: "Document",
    build: "SetUp",
    code: "DocumentCopy",
    logininfor: "DocumentChecked",
    form: "Document",
    dashboard: "HomeFilled",
    profile: "User",
    setting: "Setting",
    component: "Menu",
    guide: "Guide",
    password: "Lock",
    eye: "View",
    "eye-open": "View",
    phone: "Phone",
    email: "Message",
    date: "Calendar",
    time: "Clock",
    nested: "Menu",
    excel: "Document",
    zip: "Files",
    pdf: "Document",
    people: "User",
    more: "More",
    "more-up": "MoreFilled",
    button: "Pointer",
    star: "Star",
    link: "Link",
    shopping: "ShoppingCart",
    education: "Reading",
    money: "Money",
    example: "Postcard",
    icon: "PictureFilled",
    international: "Position",
    language: "ChatLineRound",
    theme: "Brush",
    size: "FontSize",
    number: "ScaleToOriginal",
    row: "Grid",
    table: "Grid",
    input: "Edit",
    select: "Select",
    rate: "StarFilled",
    color: "Brush",
    tab: "Menu",
    switch: "Switch",
    textarea: "EditPen",
    checkbox: "Select",
    radio: "SuccessFilled",
    cascader: "Share",
    slider: "Operation",
    upload: "Upload",
    download: "Download",
    validCode: "Key",
    clipboard: "DocumentCopy",
    chart: "TrendCharts",
    bug: "WarnTriangleFilled",
    qq: "ChatDotRound",
    wechat: "ChatDotRound",
    github: "Link",
    skill: "Medal",
    question: "QuestionFilled",
    "404": "WarningFilled",
    enter: "Right",
    exit: "Back",
    fullscreen: "FullScreen",
    "exit-fullscreen": "Close",
    lock: "Lock",
    unlock: "Unlock",
    sunny: "Sunny",
    moon: "Moon",
    "date-range": "Calendar",
    "time-range": "Clock",
    documentation: "Document",
    drag: "Rank"
  };
  return icons[icon] || "Menu";
}

/** 将若依目录、嵌套路由和外链转换为 Geeker 菜单，保留隐藏详情页和缓存语义。 */
export function formatRuoYiRouters(routers: RuoYiRoute[], parentPath = ""): Menu.MenuOptions[] {
  if (!Array.isArray(routers)) throw new Error("菜单接口返回格式错误");
  const menus = routers.map(item => {
    const external = isExternalLink(item.path);
    const innerLink = item.component === "InnerLink";
    const iframeSource = item.meta?.link || (external ? item.path : "");
    const path = external
      ? `/external/${encodeURIComponent(item.name || item.path)}`
      : item.path.startsWith("/")
        ? item.path
        : `${parentPath}/${item.path}`.replace(/\/+/g, "/");
    let query: Record<string, string> | undefined;
    if (item.query) {
      try {
        const value = JSON.parse(item.query);
        if (value && typeof value === "object" && !Array.isArray(value)) query = value;
      } catch {
        console.warn(`菜单 ${item.name || path} 的默认参数不是有效 JSON`);
      }
    }
    const menu: Menu.MenuOptions = {
      path,
      name: item.name || path.replace(/\//g, "_"),
      component: item.component,
      redirect: item.redirect && item.redirect !== "noRedirect" ? item.redirect : undefined,
      meta: {
        icon: resolveMenuIcon(item.meta?.icon),
        title: item.meta?.title || item.name || "未命名菜单",
        isLink: external && !innerLink ? item.path : "",
        iframeSrc: innerLink && isExternalLink(iframeSource) ? iframeSource : undefined,
        activeMenu: item.meta?.activeMenu,
        query,
        isHide: Boolean(item.hidden),
        isFull: false,
        isAffix: path === "/index" || path === "/home/index",
        isKeepAlive: !item.meta?.noCache
      }
    };
    if (item.children?.length) {
      menu.children = formatRuoYiRouters(item.children, path);
      // Geeker 需要目录点击地址可用，后端的 noRedirect 仅控制面包屑行为。
      if (!menu.redirect) menu.redirect = menu.children.find(child => !child.meta.isHide)?.path;
    }
    // 若依默认单子节点目录折叠，保留 alwaysShow 目录的展示要求。
    if (!item.alwaysShow && !item.hidden && menu.children?.length === 1 && !menu.children[0].meta.isHide) {
      return menu.children[0];
    }
    return menu;
  });
  if (!parentPath && !menus.some(item => item.path === "/index" || item.path === "/home/index")) {
    menus.unshift({
      path: "/home/index",
      name: "home",
      component: "home/index",
      meta: { icon: "HomeFilled", title: "首页", isHide: false, isFull: false, isAffix: true, isKeepAlive: true }
    });
  }
  return menus;
}
