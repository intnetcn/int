/* Search engine switcher: Bing / 360 / Toutiao / Baidu / Sogou / Google / Yandex
   Home page (body.ixhome): tab bar above the input box
   Other pages: small icon + dropdown menu
   All non-ASCII text is escaped, so the file works under gb18030 and utf-8 pages alike.
   Needs: cssn/se_switch.css, cssn/fluid.css, images/se/*.png|svg */
(function () {
    "use strict";

    var SE = [
        { k: "bing", n: "\u5fc5\u5e94", web: "https://www.bing.com/search?q={q}" },
        { k: "so360", n: "360", web: "https://www.so.com/s?q={q}" },
        { k: "toutiao", n: "\u5934\u6761", web: "https://so.toutiao.com/search?keyword={q}" },
        { k: "baidu", n: "\u767e\u5ea6", web: "https://www.baidu.com/s?wd={q}" },
        { k: "sogou", n: "\u641c\u72d7", web: "https://www.sogou.com/web?query={q}" },
        { k: "google", n: "\u8c37\u6b4c", web: "https://www.google.com/search?q={q}" },
        { k: "yandex", n: "Yandex", web: "https://yandex.com/search/?text={q}" }
    ];

    /* 内页下拉里出现的备选引擎 */
    var EXTRA = [
        { k: "shenma", n: "\u795e\u9a6c", web: "https://so.m.sm.cn/s?q={q}" },
        { k: "weibo", n: "\u5fae\u535a", web: "https://s.weibo.com/weibo?q={q}" },
        { k: "zhihu", n: "\u77e5\u4e4e", web: "https://www.zhihu.com/search?type=content&q={q}" },
        { k: "taobao", n: "\u6dd8\u5b9d", web: "https://s.taobao.com/search?q={q}" },
        { k: "jd", n: "\u4eac\u4e1c", web: "https://search.jd.com/Search?keyword={q}" },
        { k: "douban", n: "\u8c46\u74e3", web: "https://www.douban.com/search?q={q}" },
        { k: "bingus", n: "\u5fc5\u5e94\u56fd\u9645", web: "https://www.bing.com/search?q={q}&ensearch=1" }
    ];

    var KEY = "se_engine2", cur = "bing";
    var form = document.getElementById("sgse_f");
    var kw = document.getElementById("sgse_kw");
    var fdiv = document.getElementById("sgse_fdiv");
    var qb = document.getElementById("sgse_qb");
    var iconBox = document.getElementById("sgse_icon");
    if (!form || !kw) return;

    var HOME = (document.body && document.body.className || "").indexOf("ixhome") >= 0;

    /* resource root: this script lives in <site root>/jsn/ */
    var base = "";
    try {
        var s = (document.currentScript && document.currentScript.src) || "";
        if (s) base = s.replace(/jsn\/se_switch\.js[\?#][^\/]*$/, "").replace(/jsn\/se_switch\.js$/, "");
    } catch (e) { base = ""; }

    function iconPath(key) { return base + "images/se/" + key + (key === "google" ? ".svg" : ".png"); }
    function hasIcon(key) { for (var i = 0; i < SE.length; i++) if (SE[i].k === key) return true; return false; }
    function find(k) {
        var i;
        for (i = 0; i < SE.length; i++) if (SE[i].k === k) return SE[i];
        for (i = 0; i < EXTRA.length; i++) if (EXTRA[i].k === k) return EXTRA[i];
        return SE[0];
    }
    function save(k) { try { localStorage.setItem(KEY, k); } catch (e) {} }
    function urlFor() {
        var q = (kw.value || "").replace(/^\s+|\s+$/g, "");
        if (!q) return null;
        return find(cur).web.replace("{q}", encodeURIComponent(q));
    }
    function doSearch() {
        var u = urlFor();
        if (!u) { if (kw.focus) kw.focus(); return false; }
        window.open(u, "_blank");
        return false;
    }

    try { var saved = localStorage.getItem(KEY); if (saved && find(saved).k === saved) cur = saved; } catch (e) {}

    if (HOME) {
        /* ---- 首页：引擎标签栏 ---- */
        var host = fdiv || form.parentNode;
        var tabs = document.createElement("ul");
        tabs.id = "se_tabs";
        host.insertBefore(tabs, host.firstChild);

        var brand = document.createElement("a");
        brand.id = "se_brand";
        brand.href = "javascript:;";
        host.insertBefore(brand, form);

        var COLOR = {
            bing: "#0b7dd6", so360: "#16b04a", toutiao: "#f04142",
            baidu: "#2319dc", sogou: "#ff6a00", google: "#4285f4", yandex: "#fc3f1d"
        };

        /* 输入框左侧的当前引擎图标 */
        var qicon = null;
        if (qb) {
            qicon = document.createElement("span");
            qicon.id = "se_qicon";
            qb.insertBefore(qicon, qb.firstChild);
            qicon.onclick = function () { if (kw.focus) kw.focus(); };
        }

        var renderBrand = function () {
            var e = find(cur);
            brand.innerHTML = (hasIcon(e.k) ? '<img src="' + iconPath(e.k) + '" alt="">' : "") + "<em>" + e.n + "</em>";
            brand.style.color = COLOR[e.k] || "#333";
            if (qicon) {
                qicon.title = e.n;
                qicon.innerHTML = hasIcon(e.k) ? '<img src="' + iconPath(e.k) + '" alt="' + e.n + '">' : "";
            }
        };

        /* 让搜索框右侧与标签条最后一项（Yandex）右缘对齐、绿色按钮与最后一项左右都对齐：
           容器宽度 = 标签条实际宽度；按钮宽度 = 最后一个标签项的宽度 */
        var syncW = function () {
            var d = document.getElementById("sgse_fdiv");
            var btn = document.getElementById("sgse_btn");
            var sb = document.getElementById("sgse_sb");
            if (!d) return;
            if (window.innerWidth <= 900) {
                d.style.width = "";
                if (btn) btn.style.flex = "";
                if (sb) sb.style.width = "";
                return;
            }
            var w = tabs.getBoundingClientRect().width;
            if (w > 0) d.style.width = Math.round(w) + "px";
            var li = tabs.lastElementChild;
            if (li && btn && sb) {
                var bw = Math.round(li.getBoundingClientRect().width);
                if (bw > 0) { btn.style.flex = "0 0 " + bw + "px"; sb.style.width = bw + "px"; }
            }
        };

        var renderTabs = function () {
            var h = "", i, bg;
            for (i = 0; i < SE.length; i++) {
                bg = COLOR[SE[i].k] || "#3aa400";
                h += '<li data-k="' + SE[i].k + '"' + (SE[i].k === cur ? ' class="on" style="background:' + bg + '"' : "") + '>' +
                     '<img src="' + iconPath(SE[i].k) + '" alt=""><span>' + SE[i].n + "</span></li>";
            }
            tabs.innerHTML = h;
            renderBrand();
            syncW();
        };
        tabs.onclick = function (ev) {
            ev = ev || window.event;
            var el = ev.target || ev.srcElement;
            while (el && el.tagName !== "LI") el = el.parentNode;
            if (!el || !el.getAttribute) return;
            if (el.getAttribute("data-k")) {
                cur = find(el.getAttribute("data-k")).k;
                save(cur);
                renderTabs();
                if (kw.focus) kw.focus();
            }
        };
        renderTabs();
        if (window.addEventListener) window.addEventListener("resize", syncW);

        /* 搜索按钮文案 */
        var sb = document.getElementById("sgse_sb");
        if (sb) sb.value = "\u641c\u7d22\u4e00\u4e0b";
        window.sgse_selc = function () {};
        document.onclick = function () {};
    } else {
        /* ---- 内页：图标 + 下拉 ---- */
        if (!iconBox) {
            iconBox = document.createElement("div");
            iconBox.id = "sgse_icon";
            iconBox.title = "\u70b9\u51fb\u5207\u6362\u641c\u7d22\u5f15\u64ce";
            qb.parentNode.insertBefore(iconBox, qb);
        }
        var menu = document.getElementById("sgse_menu");
        if (!menu) {
            menu = document.createElement("ul");
            menu.id = "sgse_menu";
            (fdiv || form.parentNode).appendChild(menu);
        }

        var renderIcon = function () {
            var e = find(cur);
            iconBox.innerHTML = '<img src="' + iconPath(e.k) + '" alt="' + e.n + '"><em>' + e.n + "</em>";
        };
        var renderMenu = function () {
            var h = "", i, all = SE.concat(EXTRA);
            for (i = 0; i < all.length; i++) {
                h += '<li data-k="' + all[i].k + '"' + (all[i].k === cur ? ' class="on"' : "") +
                     (hasIcon(all[i].k) ? '><img src="' + iconPath(all[i].k) + '" alt=""><span>' : "><span>") +
                     all[i].n + "</span></li>";
            }
            menu.innerHTML = h;
        };
        var openMenu = function (v) { menu.style.display = v ? "block" : "none"; };
        var toggleMenu = function () { renderMenu(); openMenu(menu.style.display !== "block"); };
        var setEngine = function (k) {
            cur = find(k).k;
            save(cur);
            renderIcon(); renderMenu(); openMenu(false);
            if (kw.focus) kw.focus();
        };
        try { localStorage.getItem(KEY); } catch (e) {}
        renderIcon(); renderMenu(); openMenu(false);

        iconBox.onclick = function (ev) { ev = ev || window.event; if (ev && ev.stopPropagation) ev.stopPropagation(); toggleMenu(); };
        menu.onclick = function (ev) {
            ev = ev || window.event;
            var el = ev.target || ev.srcElement;
            while (el && el.tagName !== "LI") el = el.parentNode;
            if (el && el.getAttribute && el.getAttribute("data-k")) setEngine(el.getAttribute("data-k"));
            if (ev.stopPropagation) ev.stopPropagation();
        };
        document.onclick = function () { openMenu(false); };
        document.onkeydown = function () { openMenu(false); };

        window.sgse_selc = toggleMenu;
    }

    form.setAttribute("action", "javascript:;");
    form.onsubmit = function (ev) { if (ev && ev.preventDefault) ev.preventDefault(); return doSearch(); };
    /* 输入框占位提示（仅视觉提示，不影响任何既有逻辑） */
    try { if (!kw.getAttribute("placeholder")) kw.setAttribute("placeholder", "\u8BF7\u8F93\u5165\u5173\u952E\u8BCD"); } catch (e) {}
    window.sgse_sm = doSearch;
})();
