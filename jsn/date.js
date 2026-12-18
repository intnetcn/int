/*!
 * date.js - 首页 LOGO 与 7 天天气之间的日期块（公历 + 星期 + 农历）
 * 农历取自浏览器内置 ICU（Intl 中国历），不依赖任何外部接口和图片；
 * 浏览器不支持中国历时自动只显示公历，不会出现空白或报错。
 * 所有中文均用 \u 转义，GBK / UTF-8 页面通吃。
 */
(function () {
    "use strict";

    var solarEl = document.getElementById("xdSolar");
    var lunarEl = document.getElementById("xdLunar");
    if (!solarEl) { return; }

    var WEEK = ["\u5468\u65e5", "\u5468\u4e00", "\u5468\u4e8c", "\u5468\u4e09", "\u5468\u56db", "\u5468\u4e94", "\u5468\u516d"];
    var DAY_CN = ["\u521d\u4e00", "\u521d\u4e8c", "\u521d\u4e09", "\u521d\u56db", "\u521d\u4e94", "\u521d\u516d", "\u521d\u4e03", "\u521d\u516b", "\u521d\u4e5d", "\u521d\u5341",
        "\u5341\u4e00", "\u5341\u4e8c", "\u5341\u4e09", "\u5341\u56db", "\u5341\u4e94", "\u5341\u516d", "\u5341\u4e03", "\u5341\u516b", "\u5341\u4e5d", "\u4e8c\u5341",
        "\u5eff\u4e00", "\u5eff\u4e8c", "\u5eff\u4e09", "\u5eff\u56db", "\u5eff\u4e94", "\u5eff\u516d", "\u5eff\u4e03", "\u5eff\u516b", "\u5eff\u4e5d", "\u4e09\u5341"];

    var now = new Date();

    function pad2(n) { return n < 10 ? "0" + n : "" + n; }

    /* ---- 公历 + 星期 ---- */
    solarEl.appendChild(document.createTextNode(
        (now.getMonth() + 1) + "\u6708" + now.getDate() + "\u65e5 " + WEEK[now.getDay()]
    ));

    /* ---- 农历 ---- */
    function lunarText(d) {
        if (!window.Intl || !Intl.DateTimeFormat) { return ""; }
        var opt = { month: "long", day: "numeric" };
        var fmt;
        try {
            fmt = new Intl.DateTimeFormat("zh-CN-u-ca-chinese", opt);
        } catch (e) { return ""; }
        var parts;
        try { parts = fmt.formatToParts ? fmt.formatToParts(d) : null; } catch (e1) { return ""; }
        if (!parts) { return ""; }

        var mon = "", dayNum = 0, relYear = "";
        for (var i = 0; i < parts.length; i++) {
            var p = parts[i];
            if (p.type === "month") { mon = p.value; }
            else if (p.type === "day") { dayNum = parseInt(p.value, 10); }
            else if (p.type === "relatedYear") { relYear = p.value; }
        }
        if (!mon || !dayNum || isNaN(dayNum)) { return ""; }
        mon = mon.replace(/\s/g, "").replace(/\u65e5$/, "");
        var day = DAY_CN[dayNum - 1] || (dayNum + "\u65e5");
        return mon + day;
    }

    var lunar = "";
    try { lunar = lunarText(now); } catch (e2) { lunar = ""; }

    if (lunar && lunarEl) {
        lunarEl.appendChild(document.createTextNode(lunar));
    } else if (lunarEl && lunarEl.parentNode) {
        lunarEl.parentNode.removeChild(lunarEl);
    }

    var box = document.getElementById("xuwdate");
    if (box) {
        box.setAttribute("title", now.getFullYear() + "-" + pad2(now.getMonth() + 1) + "-" + pad2(now.getDate()) +
            (lunar ? ("  \u519c\u5386" + lunar) : ""));
    }
})();
