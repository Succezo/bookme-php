<?php
require_once __DIR__ . '/../.admin-headers.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/landing.php';

$pdo = Database::getConnection();
$user = null;
enforce_session_security();
if (!empty($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT id, email, name, role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}
if (!$user) { header("Location: /login.php"); exit; }

$pageId = $_GET["id"] ?? null;
$page = null;
if ($pageId) {
    $stmt = $pdo->prepare("SELECT * FROM landing_pages WHERE id = ? AND (admin_id = ? OR created_by = ?)");
    $stmt->execute([$pageId, $user["id"], $user["id"]]);
    $page = $stmt->fetch();
}
$blocks = json_decode($page["blocks"] ?? "[]", true) ?: [];
$pageTitle = $page ? htmlspecialchars($page["title"]) : "New Page";
$pageSlug = $page ? htmlspecialchars($page["slug"]) : "";
$bgColor = "#ffffff";
if ($page && $page["theme"]) {
    $t = json_decode($page["theme"], true);
    $bgColor = $t["bg_color"] ?? "#ffffff";
}
$customCss = htmlspecialchars($page["custom_css"] ?? "");
?>

<style>
.builder-layout{display:grid;grid-template-columns:230px 1fr 300px;height:calc(100vh - 140px)}
.palette{background:#f8fafc;border-right:1px solid #e2e8f0;overflow-y:auto;padding:10px}
.canvas{background:white;overflow-y:auto;padding:20px}
.props{background:#f8fafc;border-left:1px solid #e2e8f0;overflow-y:auto;padding:12px}
.palette-block{padding:8px 10px;background:white;border:1px solid #e2e8f0;border-radius:6px;margin-bottom:4px;cursor:grab;font-size:12px}
.palette-block:hover{border-color:#3b82f6;background:#eff6ff}
.canvas-block{border:2px solid transparent;border-radius:8px;padding:10px;margin-bottom:8px;cursor:pointer;position:relative;transition:border .15s}
.canvas-block:hover{border-color:#93c5fd}
.canvas-block.selected{border-color:#3b82f6;box-shadow:0 0 0 3px rgba(59,130,246,.15)}
.canvas-block .actions{position:absolute;top:3px;right:3px;display:none;gap:3px}
.canvas-block:hover .actions,.canvas-block.selected .actions{display:flex}
.abtn{padding:2px 6px;border-radius:3px;font-size:10px;border:1px solid;cursor:pointer}
.prop{margin-bottom:12px}
.prop label{display:block;font-size:11px;font-weight:600;color:#374151;margin-bottom:3px;text-transform:uppercase;letter-spacing:.3px}
.prop input,.prop textarea,.prop select{width:100%;padding:5px 8px;border:1px solid #d1d5db;border-radius:5px;font-size:12px}
.toolbar{display:flex;gap:6px;align-items:center;padding:6px 12px;background:white;border-bottom:1px solid #e2e8f0;flex-wrap:wrap}
.tabs{display:flex;gap:3px;padding:6px 12px;background:#f1f5f9;border-bottom:1px solid #e2e8f0}
.tab{padding:3px 10px;border-radius:5px;font-size:11px;cursor:pointer}
.tab.act{background:#3b82f6;color:white}
.tab:not(.act){background:white;border:1px solid #e2e8f0}
.section-title{font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.5px;margin:12px 0 4px}
</style>

<div class="toolbar">
  <div style="display:flex;align-items:center;gap:6px">
    <h3 class="font-bold text-base">Page Builder</h3>
    <input type="text" id="page-title" value="<?=$pageTitle?>" class="border border-gray-300 rounded px-2 py-1 text-xs" style="width:180px">
    <input type="text" id="page-slug" value="<?=$pageSlug?>" placeholder="page-slug" class="border border-gray-300 rounded px-2 py-1 text-xs" style="width:120px">
  </div>
  <div style="display:flex;gap:4px;margin-left:auto">
    <button onclick="savePage()" class="bg-blue-600 text-white px-3 py-1 rounded text-xs font-medium">Save</button>
    <button onclick="previewPage()" class="bg-gray-100 text-gray-700 px-2 py-1 rounded text-xs">Preview</button>
      <select id="theme-loader" onchange="loadTheme(this.value)" style="padding:4px 8px;border-radius:6px;border:1px solid #d1d5db;font-size:11px;background:white">
    <option value="">Load Theme...</option>
    <option value="general">General Business</option>
    <option value="healthcare">Healthcare</option>
    <option value="salon-spa">Salon & Spa</option>
    <option value="fitness">Fitness & Gym</option>
    <option value="legal">Law Firm</option>
    <option value="restaurant">Restaurant</option>
    <option value="education">Education</option>
    <option value="events">Events & Wedding</option>
    <option value="photography">Photography</option>
    <option value="consulting">Consulting</option>
    <option value="auto-services">Auto Services</option>
    <option value="cleaning">Cleaning</option>
    <option value="construction">Construction</option>
    <option value="travel">Travel</option>
    <option value="ecommerce">E-Commerce</option>
    <option value="pet-care">Pet Care</option>
    <option value="photobooth">Photo Booth</option>
    <option value="driving-school">Driving School</option>
    <option value="dj-entertainment">DJ & Entertainment</option>
    <option value="coaching">Life Coaching</option>
  </select>
    <button onclick="publishPage()" class="bg-green-600 text-white px-3 py-1 rounded text-xs font-medium">Publish</button>
  </div>
</div>

<div class="tabs">
  <div class="tab act">Editor</div>
  <div class="tab" onclick="showSeoTab()">SEO</div>
    <div id="seo-fields" class="hidden mt-3 p-4 border rounded-lg">
      <div class="grid gap-3">
        <div>
          <label class="block text-xs font-medium text-gray-600 mb-1">SEO Title</label>
          <input type="text" id="seo-title" value="<?= htmlspecialchars($page['seo_title'] ?? $page['title'] ?? '') ?>" class="w-full border rounded px-2 py-1 text-xs" placeholder="Page title for search engines">
        </div>
        <div>
          <label class="block text-xs font-medium text-gray-600 mb-1">Meta Description</label>
          <textarea id="seo-description" rows="2" class="w-full border rounded px-2 py-1 text-xs" placeholder="Brief description for search results"><?= htmlspecialchars($page['seo_description'] ?? $page['description'] ?? '') ?></textarea>
        </div>
        <div>
          <label class="block text-xs font-medium text-gray-600 mb-1">OG Image URL</label>
          <input type="text" id="og-image" value="<?= htmlspecialchars($page['og_image'] ?? '') ?>" class="w-full border rounded px-2 py-1 text-xs" placeholder="https://example.com/image.jpg">
        </div>
        <div class="flex gap-2 mt-2">
          <button onclick="saveSeo()" class="bg-brand-600 text-white px-3 py-1 rounded text-xs">Save SEO</button>
          <span id="seo-status" class="text-xs text-green-600 hidden">Saved!</span>
        </div>
      </div>
    </div>
  <a href="?view=landing_builder" class="tab" style="margin-left:auto">All Pages</a>
</div>

<div class="builder-layout">
  <div class="palette" id="palette"></div>
  <div class="canvas" id="canvas">
    <div id="canvas-inner" style="max-width:860px;margin:0 auto">
      <div id="blocks-container">
        <?php if (empty($blocks)) echo '<div id="empty-state" class="text-center py-16 text-gray-400"><div style="font-size:40px">🎨</div><p class="font-medium">Click or drag blocks to start</p></div>';
        foreach ($blocks as $i => $block): $bt = $block["type"] ?? ""; $bc = $block["content"] ?? []; $bs = $block["styles"] ?? [];
        ?>
        <div class="canvas-block" data-index="<?=$i?>" onclick="selectBlock(this,<?=$i?>)" ondragover="event.preventDefault()">
          <div class="actions">
            <button class="abtn bg-blue-50 text-blue-600" onclick="event.stopPropagation();moveBlock(<?=$i?>,-1)">↑</button>
            <button class="abtn bg-blue-50 text-blue-600" onclick="event.stopPropagation();moveBlock(<?=$i?>,1)">↓</button>
            <button class="abtn bg-red-50 text-red-600" onclick="event.stopPropagation();deleteBlock(<?=$i?>)">✕</button>
            <button class="abtn bg-green-50 text-green-600" onclick="event.stopPropagation();dupBlock(<?=$i?>)">⧉</button>
          </div>
          <div class="preview"><?=Landing::renderBlockPreview($bt, $bc, $bs)?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="props">
    <div id="no-sel" class="text-center py-6 text-gray-400"><div style="font-size:28px">👈</div><p class="text-xs">Select a block to edit</p></div>
    <div id="blk-props" style="display:none">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
        <h4 class="font-bold text-xs" id="blk-type">Block</h4>
        <button onclick="deleteSelected()" class="text-xs text-red-600 hover:underline">Delete</button>
      </div>
      <div id="prop-fields"></div>
    </div>
    <div style="border-top:1px solid #e2e8f0;padding-top:12px;margin-top:12px">
      <h4 class="font-bold text-xs mb-2">Page Settings</h4>
      <div class="prop"><label>Page Background</label><input type="color" id="pg-bg" value="<?=$bgColor?>" onchange="updBg()" style="width:36px;height:26px"></div>
      <div class="prop"><label>Custom CSS</label><textarea id="pg-css" class="text-xs font-mono" rows="4"><?=$customCss?></textarea></div>
    </div>
  </div>
</div>

<input type="hidden" id="page-id" value="<?=htmlspecialchars($pageId ?? "")?>">
<script>
const BT=[
{type:"hero",icon:"🎯",cat:"Layout"},{type:"heading",icon:"📝",cat:"Layout"},{type:"text",icon:"📄",cat:"Layout"},
{type:"columns",icon:"▥",cat:"Layout"},{type:"spacer",icon:"↕",cat:"Layout"},{type:"image",icon:"🖼",cat:"Layout"},
{type:"button",icon:"🔘",cat:"Interactive"},{type:"cta",icon:"📣",cat:"Interactive"},{type:"form",icon:"📋",cat:"Interactive"},
{type:"booking_form",icon:"📅",cat:"Interactive"},{type:"chat_wizard",icon:"💬",cat:"Interactive"},{type:"whatsapp_float",icon:"📲",cat:"Interactive"},
{type:"features",icon:"⭐",cat:"Content"},{type:"testimonial",icon:"💬",cat:"Content"},{type:"pricing",icon:"💰",cat:"Content"},
{type:"faq",icon:"❓",cat:"Content"},{type:"team",icon:"👥",cat:"Content"},{type:"services",icon:"🛎",cat:"Content"},
{type:"video",icon:"🎬",cat:"Media"},{type:"gallery",icon:"🖼",cat:"Media"},{type:"map",icon:"🗺",cat:"Media"},{type:"counter",icon:"🔢",cat:"Media"},
{type:"custom_html",icon:"💻",cat:"Other"},{type:"divider",icon:"➖",cat:"Other"},{type:"footer",icon:"🔗",cat:"Other"}
];
const pal=document.getElementById("palette"),cats={};
BT.forEach(b=>{cats[b.cat]=cats[b.cat]||[];cats[b.cat].push(b)});
Object.entries(cats).forEach(([cat,blks])=>{
  pal.innerHTML+='<div class="section-title">'+cat+"</div>";
  blks.forEach(b=>{pal.innerHTML+='<div class="palette-block" draggable="true" data-type="'+b.type+'">'+b.icon+" "+b.type.replace(/_/g," ").replace(/\b\w/g,c=>c.toUpperCase())+"</div>"});
});
document.querySelectorAll(".palette-block").forEach(b=>{
  b.addEventListener("dragstart",e=>e.dataTransfer.setData("type",b.dataset.type));
  b.addEventListener("click",()=>addBlock(b.dataset.type));
});
const canvas=document.getElementById("canvas");
canvas.addEventListener("dragover",e=>e.preventDefault());
canvas.addEventListener("drop",e=>{e.preventDefault();const t=e.dataTransfer.getData("type");if(t)addBlock(t)});
let PD=[],selIdx=-1;

function getDefaults(t){
  const M={
hero:{content:{heading:"Welcome",subtitle:"Your tagline here",buttonText:"Get Started",buttonLink:"#",bgColor:"#3b82f6"},styles:{}},
heading:{content:{text:"New Heading",level:"h2",align:"center"},styles:{color:"#1e293b"}},
text:{content:{text:"Write your text here. Supports multi-line content."},styles:{fontSize:"16px"}},
columns:{content:{left:"Left column content",right:"Right column content",gap:"24"},styles:{}},
spacer:{content:{height:"40"},styles:{}},
image:{content:{src:"",alt:"Image",borderRadius:"8",height:"300"},styles:{}},
button:{content:{text:"Click Me",link:"#",style:"primary",align:"center"},styles:{}},
cta:{content:{heading:"Ready to Start?",subtitle:"Join thousands of happy customers",buttonText:"Get Started",buttonLink:"#",bgColor:"#3b82f6"},styles:{}},
form:{content:{heading:"Contact Us",fields:"name,email,phone,message",submitText:"Send",bgColor:"#f8fafc"},styles:{}},
booking_form:{content:{heading:"Book Appointment",submitText:"Confirm Booking"},styles:{}},
chat_wizard:{content:{title:"Chat Support",subtitle:"Fast reply",welcomeMsg:"Hi! How can we help?",channels:"whatsapp,chat",phone:""},styles:{}},
whatsapp_float:{content:{phone:"",message:"Hi, I need help",position:"bottom-right"},styles:{}},
features:{content:{title:"Features",items:"Fast,Safe,Secure,Reliable",icons:"fa-bolt,fa-shield,fa-heart,fa-check"},styles:{columns:"3"}},
testimonial:{content:{text:"Amazing service!",author:"John Doe",role:"CEO"},styles:{bgColor:"#f8fafc"}},
pricing:{content:{title:"Pricing Plans",plans:"Basic,Pro,Enterprise",prices:"$9/mo,$29/mo,$99/mo",highlighted:"1"},styles:{}},
faq:{content:{title:"Frequently Asked Questions",items:"What are hours?|9am-5pm|How do I book?|Use our form"},styles:{}},
team:{content:{title:"Our Team",members:"John|CEO,Jane|CTO,Bob|COO"},styles:{}},
services:{content:{title:"Our Services"},styles:{columns:"3"}},
video:{content:{url:"",platform:"youtube",height:"400"},styles:{}},
gallery:{content:{images:"",columns:"3",gap:"8"},styles:{}},
map:{content:{address:"",lat:"",lng:""},styles:{height:"300"}},
counter:{content:{items:"Happy Clients,Years",values:"500,12"},styles:{bgColor:"#3b82f6",textColor:"#ffffff"}},
custom_html:{content:{html:"<p>Custom content here</p>"},styles:{}},
divider:{content:{style:"solid",color:"#e2e8f0",thickness:"1"},styles:{}},
footer:{content:{copyright:"&copy; "+new Date().getFullYear()+" Your Business"},styles:{bgColor:"#1e293b",textColor:"#94a3b8"}}
};
return M[t]||{content:{},styles:{}};
}

function addBlock(t){
  const es=document.getElementById("empty-state");
  if(es)es.remove();
  PD.push(getDefaults(t));
  renderBlocks();
  selBlock(PD.length-1);
}
function esc(v){return(v||"").replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;")}

function rp(type,c,s){
var o={
hero:"<div style=\"background:linear-gradient(135deg,"+esc(c.bgColor||"#3b82f6")+",#1e40af);color:white;padding:60px 24px;text-align:center;border-radius:8px\"><h1 style=\"font-size:2rem;font-weight:bold;margin-bottom:8px\">"+esc(c.heading)+"</h1><p style=\"opacity:.9;margin-bottom:16px\">"+esc(c.subtitle)+"</p><span style=\"background:white;color:"+esc(c.bgColor||"#3b82f6")+";padding:8px 24px;border-radius:8px;font-weight:600\">"+esc(c.buttonText)+"</span></div>",
heading:"<"+(c.level||"h2")+' style="font-size:1.75rem;font-weight:bold;text-align:'+(c.align||"center")+";color:"+(s.color||"#1e293b")+";margin:16px 0\">"+esc(c.text)+"</"+(c.level||"h2")+">",
text:"<p style=\"color:#374151;line-height:1.7;font-size:"+(s.fontSize||"16px")+"\">"+esc(c.text||c.content)+"</p>",
columns:"<div style=\"display:grid;grid-template-columns:1fr 1fr;gap:"+(c.gap||24)+"px\"><div style=\"background:#f8fafc;padding:16px;border-radius:8px\">"+esc(c.left)+"</div><div style=\"background:#f8fafc;padding:16px;border-radius:8px\">"+esc(c.right)+"</div></div>",
spacer:"<div style=\"height:"+(c.height||40)+"px;background:repeating-linear-gradient(45deg,#f1f5f9,#f1f5f9 10px,#e2e8f0 10px,#e2e8f0 20px);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#94a3b8\">"+(c.height||40)+"px</div>",
image:"<div style=\"background:#f1f5f9;padding:"+(c.height||300)+"px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#94a3b8\">"+(c.src?'<img src="'+esc(c.src)+'" style="max-width:100%">':'🖼 '+esc(c.alt||"Add image"))+"</div>",
button:"<div style=\"text-align:"+(c.align||"center")+"\"><a href=\""+esc(c.link)+"\" style=\"display:inline-block;padding:10px 24px;background:"+(c.style!=="secondary"?"#3b82f6":"#f1f5f9")+";color:"+(c.style!=="secondary"?"white":"#374151")+";border-radius:8px;font-weight:600;text-decoration:none\">"+esc(c.text)+"</a></div>",
cta:"<div style=\"background:linear-gradient(135deg,"+esc(c.bgColor||"#3b82f6")+",#1e40af);color:white;padding:48px 24px;text-align:center;border-radius:8px\"><h2 style=\"font-size:1.5rem;font-weight:bold;margin-bottom:8px\">"+esc(c.heading)+"</h2><p style=\"opacity:.9;margin-bottom:16px\">"+esc(c.subtitle)+"</p><span style=\"background:white;color:"+esc(c.bgColor||"#3b82f6")+";padding:10px 28px;border-radius:8px;font-weight:600\">"+esc(c.buttonText)+"</span></div>",
form:"<div style=\"background:"+(c.bgColor||"#f8fafc")+";padding:32px;border-radius:8px\"><h3 style=\"font-weight:bold;margin-bottom:16px;text-align:center\">"+esc(c.heading)+"</h3>"+(c.fields||"name,email").split(",").map(f=>'<input placeholder="'+f+'" style="padding:8px 12px;border:1px solid #d1d5db;border-radius:6px;margin-bottom:8px;width:100%">').join("")+'<button style="padding:10px;background:#3b82f6;color:white;border:none;border-radius:6px;font-weight:600;width:100%">'+(c.submitText||"Send")+"</button></div>",
booking_form:"<div style=\"background:white;border:2px solid #3b82f6;padding:32px;border-radius:8px\"><h3 style=\"font-weight:bold;margin-bottom:16px;text-align:center\">"+esc(c.heading)+"</h3><p style=\"text-align:center;color:#6b7280;font-size:13px\">Service → Date → Time → Details → Confirm</p></div>",
chat_wizard:"<div style=\"background:#f0fdf4;border:2px solid #22c55e;padding:20px;border-radius:12px\"><div style=\"display:flex;align-items:center;gap:8px;margin-bottom:8px\"><span style=\"width:36px;height:36px;background:#22c55e;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white\">💬</span><div><strong>"+esc(c.title)+'</strong><p style="font-size:12px;color:#6b7280">'+esc(c.subtitle)+"</p></div></div><div style=\"background:white;border-radius:8px;padding:12px\">"+(c.welcomeMsg||"Hi!")+"</div></div>",
whatsapp_float:"<div style=\"display:flex;align-items:center;gap:8px;padding:12px;background:#f0fdf4;border-radius:8px\"><span style=\"width:40px;height:40px;background:#25d366;border-radius:50%;display:flex;align-items:center;justify-content:center;color:white;font-weight:bold\">W</span><div><strong>WhatsApp Chat</strong></div></div>",
video:"<div style=\"background:#1e293b;padding:"+(c.height||300)+"px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white\">🎬 "+(c.platform||"Video")+"</div>",
gallery:"<div style=\"display:grid;grid-template-columns:repeat("+(c.columns||3)+",1fr);gap:"+(c.gap||8)+"px\">"+(c.images||"").split(",").filter(Boolean).map(()=>'<div style="aspect-ratio:1;background:#e2e8f0;border-radius:4px;display:flex;align-items:center;justify-content:center;color:#94a3b8">🖼</div>').join("")+"</div>",
map:"<div style=\"background:#e2e8f0;height:"+(s.height||300)+"px;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#64748b\">🗺 "+esc(c.address||"Map")+"</div>",
counter:"<div style=\"background:"+(s.bgColor||"#3b82f6")+";color:"+(s.textColor||"white")+";padding:32px;border-radius:8px;display:flex;justify-content:center;gap:32px\"><div style=\"text-align:center\"><div style=\"font-size:2rem;font-weight:bold\">"+(c.values||"0").split(",")[0]+'</div><div style="font-size:14px;opacity:.8">'+(c.items||"").split(",")[0]+"</div></div></div>",
features:'<div style="text-align:center;margin-bottom:16px"><h3 style="font-weight:bold">'+esc(c.title)+'</h3></div><div style="display:grid;grid-template-columns:repeat('+(s.columns||3)+',1fr);gap:16px">'+(c.items||"").split(",").filter(Boolean).map((item,idx)=>{const ic=(c.icons||"").split(",")[idx]||"⭐";return'<div style="text-align:center;padding:16px;background:#f8fafc;border-radius:8px"><div style="font-size:24px;margin-bottom:8px">'+ic+'</div><p style="font-size:14px;font-weight:500">'+esc(item)+"</p></div>"}).join("")+"</div>",
testimonial:"<div style=\"background:"+(s.bgColor||"#f8fafc")+";padding:24px;border-radius:8px;text-align:center\"><p style=\"font-style:italic;color:#4b5563;margin-bottom:12px\">\""+esc(c.text)+"\"</p><p style=\"font-weight:600;font-size:14px\">"+esc(c.author)+'</p><p style="font-size:12px;color:#6b7280">'+esc(c.role)+"</p></div>",
pricing:'<div style="text-align:center;margin-bottom:16px"><h3 style="font-weight:bold;font-size:1.5rem">'+esc(c.title)+'</h3></div><div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">'+(c.plans||"").split(",").map((p,idx)=>{const hl=c.highlighted==String(idx);return'<div style="border:2px solid '+(hl?"#3b82f6":"#e2e8f0")+";border-radius:12px;padding:24px;min-width:140px;"+(hl?"transform:scale(1.05)":"")+'"><div style="font-weight:bold">'+esc(p)+'</div><div style="font-size:1.75rem;font-weight:bold;color:#3b82f6;margin:8px 0">'+(c.prices||"").split(",")[idx]+"</div></div>"}).join("")+"</div>",
faq:'<div style="max-width:600px"><h3 style="font-weight:bold;text-align:center;margin-bottom:16px">'+esc(c.title)+"</h3>"+(c.items||"").split(",").filter(Boolean).map(item=>{const[q,a]=item.split("|");return"<details style=\"border:1px solid #e2e8f0;border-radius:8px;margin-bottom:8px;padding:8px 12px\"><summary style=\"cursor:pointer;font-weight:500;font-size:14px\">"+esc(q)+'</summary><p style="margin-top:8px;font-size:13px;color:#6b7280">'+esc(a)+"</p></details>"}).join("")+"</div>",
team:'<div style="text-align:center;margin-bottom:16px"><h3 style="font-weight:bold">'+esc(c.title)+'</h3></div><div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap">'+(c.members||"").split(",").filter(Boolean).map(m=>{const[n,r]=m.split("|");return'<div style="text-align:center"><div style="width:56px;height:56px;background:#e2e8f0;border-radius:50%;margin:0 auto 8px;display:flex;align-items:center;justify-content:center">👤</div><div style="font-weight:500;font-size:14px">'+esc(n)+'</div><div style="font-size:12px;color:#6b7280">'+esc(r)+"</div></div>"}).join("")+"</div>",
services:'<div style="text-align:center;margin-bottom:16px"><h3 style="font-weight:bold;font-size:1.5rem">'+esc(c.title)+'</h3></div><div style="display:grid;grid-template-columns:repeat('+(s.columns||3)+',1fr);gap:16px"><div style="border:1px solid #e2e8f0;border-radius:8px;padding:16px"><div style="width:40px;height:40px;background:#dbeafe;border-radius:8px;margin-bottom:8px;display:flex;align-items:center;justify-content:center">🛎</div><div style="font-weight:600">Service</div><p style="font-size:13px;color:#6b7280">$50 · 60 min</p></div></div>',
custom_html:'<div style="border:2px dashed #d1d5db;padding:16px;border-radius:8px;font-size:13px;color:#6b7280">💻 Custom HTML</div>',
divider:'<hr style="border:none;border-top:'+(c.thickness||1)+"px "+(c.style||"solid")+" "+(c.color||"#e2e8f0")+';margin:16px 0">',
footer:'<div style="background:'+(s.bgColor||"#1e293b")+";color:"+(s.textColor||"#94a3b8")+';padding:24px;text-align:center;border-radius:8px;font-size:13px">'+(c.copyright||"© "+new Date().getFullYear())+"</div>"
};
if(!o[type])return'<div style="padding:16px;background:#f8fafc;border-radius:8px;text-align:center;color:#6b7280">📦 '+type+"</div>";
return o[type];
}

function renderBlocks(){
  const ct=document.getElementById("blocks-container");
  if(!PD.length){ct.innerHTML='<div class="text-center py-16 text-gray-400" id="empty-state"><div style="font-size:40px">🎨</div><p class="font-medium">Click or drag blocks to start</p></div>';return}
  ct.innerHTML=PD.map((b,i)=>'<div class="canvas-block" data-index="'+i+'" onclick="selBlock(this,'+i+')"><div class="actions"><button class="abtn bg-blue-50 text-blue-600" onclick="event.stopPropagation();moveBlock('+i+',-1)">↑</button><button class="abtn bg-blue-50 text-blue-600" onclick="event.stopPropagation();moveBlock('+i+',1)">↓</button><button class="abtn bg-red-50 text-red-600" onclick="event.stopPropagation();delBlock('+i+')">✕</button><button class="abtn bg-green-50 text-green-600" onclick="event.stopPropagation();dupBlock('+i+')">⧉</button></div><div class="preview">'+rp(b.type,b.content,b.styles)+'</div></div>').join("");
}

function selBlock(el,idx){
  document.querySelectorAll(".canvas-block").forEach(b=>b.classList.remove("selected"));
  el.classList.add("selected");
  selIdx=idx;showProps(idx);
}
function showProps(idx){
  const block=PD[idx];if(!block)return;
  document.getElementById("no-sel").style.display="none";
  document.getElementById("blk-props").style.display="block";
  document.getElementById("blk-type").textContent=block.type.replace(/_/g," ").replace(/\b\w/g,c=>c.toUpperCase())+" Block";
  const fields=document.getElementById("prop-fields");
  const c=block.content;
  let h="";
  for(const[key,val]of Object.entries(c)){
    if(typeof val==="boolean"){
      h+='<div class="prop"><label>'+key+'</label><select onchange="updProp('+idx+",'"+key+"',this.value='1'||this.value==='1')" class="text-xs"><option value="1" "+(val?"selected":"")+">Yes</option><option value="0" "+(!val?"selected":"")+">No</option></select></div>";
    } else if((key.toLowerCase().indexOf("color")>=0)){
      h+='<div class="prop"><label>'+key+'</label><input type="color" value="'+(val||"#000")+'" onchange="updProp('+idx+",'"+key+"',this.value)" style="width:40px;height:24px"> <input type="text" value=""+esc(val)+"" class="text-xs" style="width:70px" onchange="updProp("+idx+",'"+key+"',this.value)"></div>";
    } else if(((val||"")+"").length>100){
      h+='<div class="prop"><label>'+key+'</label><textarea onchange="updProp('+idx+",'"+key+"',this.value)" class="text-xs" rows="3">"+esc(val)+"</textarea></div>";
    } else {
      h+='<div class="prop"><label>'+key+'</label><input type="text" value="'+esc(val)+'" onchange="updProp('+idx+",'"+key+"',this.value)" class="text-xs"></div>";
    }
  }
  fields.innerHTML=h||'<p class="text-xs text-gray-400">No editable properties</p>';
}
function updProp(idx,key,val){PD[idx].content[key]=val;renderBlocks();selByIdx(idx)}
function selByIdx(idx){const bs=document.querySelectorAll(".canvas-block");if(bs[idx])selBlock(bs[idx],idx)}
function moveBlock(idx,dir){const n=idx+dir;if(n<0||n>=PD.length)return;[PD[idx],PD[n]]=[PD[n],PD[idx]];renderBlocks();selByIdx(n)}
function delBlock(idx){PD.splice(idx,1);renderBlocks();document.getElementById("no-sel").style.display="block";document.getElementById("blk-props").style.display="none"}
function dupBlock(idx){PD.splice(idx+1,0,JSON.parse(JSON.stringify(PD[idx])));renderBlocks()}
function deleteSelected(){if(selIdx>=0)delBlock(selIdx)}
function updBg(){document.getElementById("canvas").style.background=document.getElementById("pg-bg").value}

async function savePage(){
  const title=document.getElementById("page-title").value;
  const slug=document.getElementById("page-slug").value;
  const css=document.getElementById("pg-css").value;
  const id=document.getElementById("page-id").value;
  const theme={bg_color:document.getElementById("pg-bg").value};
  const r=await fetch("/api/v2/api.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({endpoint:"pages",action:id?"update_landing":"create_landing",id,title,slug,blocks:JSON.stringify(PD),custom_css:css,theme:JSON.stringify(theme)})});
  const j=await r.json();
  if(j.id&&!id){document.getElementById("page-id").value=j.id;history.replaceState(null,"","?view=landing_builder&id="+j.id);}
  showToast(j.id?"Saved!":"Error");
}
async function publishPage(){
  await savePage();
  const id=document.getElementById("page-id").value;
  await fetch("/api/v2/api.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({endpoint:"pages",action:"publish",id})});
  showToast("Published!");
}
function previewPage(){window.open("/p/"+(document.getElementById("page-slug").value||"preview"),"_blank")}
function showToast(msg){const t=document.createElement("div");t.style.cssText="position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#1e293b;color:white;padding:8px 20px;border-radius:6px;font-size:13px;z-index:9999";t.textContent=msg;document.body.appendChild(t);setTimeout(()=>t.remove(),2500)}

let dragI=null;
document.addEventListener("dragstart",e=>{const b=e.target.closest(".canvas-block");if(b)dragI=parseInt(b.dataset.index)});
document.addEventListener("dragover",e=>{const b=e.target.closest(".canvas-block");if(b)e.preventDefault()});
document.addEventListener("drop",e=>{const b=e.target.closest(".canvas-block");if(b&&dragI!==null){e.preventDefault();const ti=parseInt(b.dataset.index);[PD[dragI],PD[ti]]=[PD[ti],PD[dragI]];renderBlocks()}});

PD = <?=json_encode($blocks)?>;
updBg();

async function loadTheme(slug) {
  if (!slug) return;
  const r = await fetch('/data/themes.php');
  const themes = await r.json();
  if (themes[slug]) {
    PD = themes[slug].blocks.map((b,i) => ({...b, content:{...b.content}, _idx: i}));
    renderBlocks();
    showToast('Theme loaded: ' + themes[slug].name);
  }
}
</script>
