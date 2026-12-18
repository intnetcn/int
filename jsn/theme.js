/*!
 * theme.js - 天衍网站导航 · 主题切换
 * 右下角生成一个极小的配色面板，选择存 localStorage（键 ty_theme）。
 * 只改 <html data-theme> 与一行 localStorage，不触碰页面结构、样式表优先级和链接。
 * 所有中文均用 \u 转义，GBK / UTF-8 页面通吃。
 */
(function () {
    "use strict";

    var KEY = "ty_theme";
    var DEFAULT = "green";
    var THEMES = [
        { k: "green", n: "\u7af9\u9752\u7eff", c: "#36a603" },
        { k: "blue",  n: "\u7ecf\u5178\u84dd", c: "#2b7bd6" },
        { k: "amber", n: "\u6696\u7425\u73c0", c: "#d97a1e" },
        { k: "night", n: "\u6697\u591c",     c: "#2b3035" }
    ];

    var html = document.documentElement;

    function read() {
        try {
            var v = localStorage.getItem(KEY);
            for (var i = 0; i < THEMES.length; i++) { if (THEMES[i].k === v) { return v; } }
        } catch (e) {}
        return DEFAULT;
    }

    function write(k) {
        try { localStorage.setItem(KEY, k); } catch (e) {}
    }

    function apply(k) {
        if (k === DEFAULT) { html.removeAttribute("data-theme"); }
        else { html.setAttribute("data-theme", k); }
    }

    var current = read();
    apply(current);

    function build() {
        if (document.getElementById("tyTheme")) { return; }
        var box = document.createElement("div");
        box.id = "tyTheme";
        var tip = document.createElement("span");
        tip.className = "tyt";
        tip.appendChild(document.createTextNode("\u4e3b\u9898"));
        box.appendChild(tip);
        for (var i = 0; i < THEMES.length; i++) {
            (function (t) {
                var a = document.createElement("a");
                a.setAttribute("href", "javascript:;");
                a.setAttribute("data-th", t.k);
                a.setAttribute("title", t.n);
                a.style.background = t.c;
                a.appendChild(document.createTextNode(t.n));
                a.onclick = function () {
                    current = t.k;
                    apply(current);
                    write(current);
                    mark();
                    return false;
                };
                box.appendChild(a);
            })(THEMES[i]);
        }
        document.body.appendChild(box);
        mark();
    }

    function mark() {
        var as = document.querySelectorAll("#tyTheme a");
        for (var i = 0; i < as.length; i++) {
            var on = as[i].getAttribute("data-th") === current;
            as[i].className = on ? "on" : "";
        }
    }

    if (document.body) { build(); }
    else if (document.addEventListener) {
        document.addEventListener("DOMContentLoaded", build, false);
    }
})();
