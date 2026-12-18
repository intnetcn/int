/* 首页背景音乐：右下角播放/暂停按钮，音频文件 adu/dlang.mp3（循环播放）
   用法：页面引入 cssn/bgm.css + jsn/bgm.js 即可，按钮与 <audio> 由脚本自动创建 */
(function () {
    "use strict";
    if (document.getElementById("bgmBtn")) return;

    /* 资源根路径：脚本位于 <站点根>/jsn/ 下 */
    var base = "";
    try {
        var s = (document.currentScript && document.currentScript.src) || "";
        if (s) base = s.replace(/jsn\/bgm\.js[\?#][^\/]*$/, "").replace(/jsn\/bgm\.js$/, "");
    } catch (e) { base = ""; }

    var audio = document.createElement("audio");
    audio.id = "bgmAudio";
    audio.src = base + "adu/dlang.mp3";
    audio.loop = true;
    audio.preload = "none";
    audio.volume = 0.55;
    audio.style.display = "none";
    document.body.appendChild(audio);

    var btn = document.createElement("div");
    btn.id = "bgmBtn";
    btn.title = "\u64ad\u653e\u80cc\u666f\u97f3\u4e50";
    btn.innerHTML = '<span class="bgm-play"></span>';
    document.body.appendChild(btn);

    var tip = document.createElement("div");
    tip.id = "bgmTip";
    document.body.appendChild(tip);

    var tipTimer = null;
    function showTip(t) {
        tip.textContent = t;
        tip.style.display = "block";
        if (tipTimer) clearTimeout(tipTimer);
        tipTimer = setTimeout(function () { tip.style.display = "none"; }, 1600);
    }

    function paint(playing) {
        btn.className = playing ? "playing" : "";
        btn.innerHTML = playing ? '<span class="bgm-pause"><i></i><i></i></span>' : '<span class="bgm-play"></span>';
        btn.title = playing ? "\u6682\u505c\u80cc\u666f\u97f3\u4e50" : "\u64ad\u653e\u80cc\u666f\u97f3\u4e50";
    }

    audio.addEventListener("play", function () { paint(true); });
    audio.addEventListener("pause", function () { paint(false); });
    audio.addEventListener("error", function () { showTip("\u97f3\u9891\u52a0\u8f7d\u5931\u8d25"); paint(false); });

    btn.onclick = function () {
        if (audio.paused) {
            var p = audio.play();
            if (p && p.catch) p.catch(function () { showTip("\u97f3\u9891\u52a0\u8f7d\u5931\u8d25"); });
            showTip("\u6b63\u5728\u64ad\u653e\u80cc\u666f\u97f3\u4e50");
        } else {
            audio.pause();
            showTip("\u5df2\u6682\u505c");
        }
    };

    paint(false);
})();
