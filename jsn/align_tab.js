/*!
 * align_tab.js - 让搜索卡片里的引擎标签条（必应/360/…）左边框与下方搜索输入框左对齐
 * 只给 #se_tabs 加一个左侧内边距，等于“当前引擎标识块”的宽度；
 * 换引擎时标识块变宽会自动重算，窄屏（标识块隐藏）则清零。
 * 不改动搜索框、按钮和任何 DOM 结构。
 */
(function () {
    "use strict";

    var tabs = document.getElementById("se_tabs");
    var qb = document.getElementById("sgse_qb");
    var brand = document.getElementById("se_brand");
    if (!tabs || !qb) { return; }

    function sync() {
        try {
            if (!brand || brand.offsetWidth === 0 || brand.offsetHeight === 0) {
                tabs.style.paddingLeft = "0";
                return;
            }
            var t = tabs.getBoundingClientRect();
            var q = qb.getBoundingClientRect();
            var pad = Math.round(q.left - t.left);
            tabs.style.paddingLeft = (pad > 0 ? pad : 0) + "px";
        } catch (e) {}
    }

    sync();

    if (window.addEventListener) {
        window.addEventListener("resize", sync, false);
        window.addEventListener("load", sync, false);
    }
    setTimeout(sync, 120);
    setTimeout(sync, 600);
    setTimeout(sync, 1600);

    if (window.MutationObserver && brand) {
        try {
            new MutationObserver(sync).observe(brand, { childList: true, subtree: true, characterData: true });
        } catch (e1) {}
    }
})();
