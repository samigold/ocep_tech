<?php

include("config.php");
include("functions.php");
include("uilang.php");

$deccount = 2;
if($cfg->disabledecimals == 1)
	$deccount = 0;

//Escape text for HTML without double-encoding entities that are already stored
function esc($text){
	return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8", false);
}

//Stored text as plain text, for use in JavaScript
function plain($text){
	return html_entity_decode((string)$text, ENT_QUOTES, "UTF-8");
}

//Product picture path, falling back to a placeholder
function productimage($row){
	return $row["picture"] == "" ? "images/noimage.svg" : "pictures/" . $row["picture"];
}

function producturl($row){
	global $baseurl;
	return $baseurl . "?post=" . urlencode($row["postid"]);
}

//Plain-text start of a product description
function summary($html, $length){
	$text = trim(plain(strip_tags((string)$html)));
	if(preg_match("/^.{" . $length . "}(?=.)/us", $text, $match))
		$text = rtrim($match[0]) . "...";
	return $text;
}

function money($amount){
	global $currencysymbol, $deccount;
	return $currencysymbol . number_format($amount, $deccount);
}

//Price to pay: the discount price when there is one
function saleprice($row){
	return $row["discountprice"] != 0 ? $row["discountprice"] : $row["normalprice"];
}

//Current price, with the old price struck through when discounted
function pricehtml($row){
	$html = "<span class='price thiscurrentpricedisplay'>" . money(saleprice($row)) . "</span>";
	if($row["discountprice"] != 0)
		$html .= " <del class='oldprice'>" . money($row["normalprice"]) . "</del>";
	return $html;
}

//Hidden fields that storefront.js reads. They must sit inside an element with data-product.
function productfields($row){
	?>
	<div class="realproducttitle" hidden><?php echo esc($row["title"]) ?></div>
	<div class="prodimage" hidden><?php echo esc(productimage($row)) ?></div>
	<div class="thiscurrentprice" hidden><?php echo saleprice($row) ?></div>
	<?php
}

//- 1 +, shown once the product is in the cart
function stepper(){
	?>
	<div class="stepper" role="group" aria-label="<?php echo uilang("Quantity") ?>" style="display: none;">
		<button type="button" class="stepdown" aria-label="<?php echo uilang("Remove one") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg></button>
		<span class="stepcount" aria-live="polite">1</span>
		<button type="button" class="stepup" aria-label="<?php echo uilang("Add one") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12M12 6v12"/></svg></button>
	</div>
	<?php
}

//Specifications mentioned in the product's name or description. Anything not mentioned is left out.
function specs($row){
	$text = plain(strip_tags(str_replace("<", " <", $row["title"] . " | " . $row["content"])));
	$found = array();
	if(preg_match('/\b([1-3]\d(?:\.\d)?)\s*-?\s*(?:inch(?:es)?\b|["\x{201D}\x{2033}])/iu', $text, $match))
		$found[] = array("display", $match[1] . "-inch", uilang("Display"));
	if(preg_match('/\b(?:Core\s+(?:i[3579]|Ultra\s+\d)|Ryzen\s+\d|Celeron|Pentium|Xeon|i[3579]|Apple\s+M\d)\b/i', $text, $match))
		$found[] = array("processor", preg_match('/^i\d$/i', $match[0]) ? "Core " . strtolower($match[0]) : $match[0], uilang("Processor"));
	if(preg_match('/\b(\d{1,3})\s*GB\s*(?:DDR\d\w*\s*)?(?:RAM|memory)\b/i', $text, $match))
		$found[] = array("memory", $match[1] . "GB", uilang("Memory"));
	if(preg_match('/\b(\d{3,4}\s*GB|\d\s*TB)\s*(?:NVMe\s*|M\.2\s*|PCIe\s*)*(SSD|HDD|eMMC|storage|ROM)\b/i', $text, $match))
		$found[] = array("storage", str_replace(" ", "", $match[1]), ctype_lower($match[2]) || strtoupper($match[2]) == "ROM" ? uilang("Storage") : strtoupper($match[2]));
	return $found;
}

function specicon($name){
	$paths = array(
		"display" => '<rect x="3" y="5" width="18" height="13" rx="1.5"/><path d="M8 21h8"/>',
		"processor" => '<rect x="6" y="6" width="12" height="12" rx="1.5"/><path d="M10 10h4v4h-4zM9 3v3M15 3v3M9 18v3M15 18v3M3 9h3M3 15h3M18 9h3M18 15h3"/>',
		"memory" => '<path d="M3 7h18v10h-3v-2h-2v2H8v-2H6v2H3zM8 10v2M12 10v2M16 10v2"/>',
		"storage" => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 14h16M8 17h.01M12 17h4"/>',
	);
	return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function speclist($row, $limit){
	$specs = array_slice(specs($row), 0, $limit);
	if(count($specs) == 0)
		return;
	echo '<ul class="specs">';
	foreach($specs as $spec)
		echo "<li>" . specicon($spec[0]) . "<span><strong>" . esc($spec[1]) . "</strong> <small>" . esc($spec[2]) . "</small></span></li>";
	echo "</ul>";
}

//"Save" label for discounted products
function savelabel($row){
	if($row["discountprice"] != 0 && $row["discountprice"] < $row["normalprice"])
		echo '<span class="sale">' . uilang("Save") . " " . money($row["normalprice"] - $row["discountprice"]) . "</span>";
}

function categoryurl($category){
	global $baseurl;
	return $baseurl . "#filtercat=" . rawurlencode(plain($category));
}

function productcard($row){
	global $baseurl, $thumbnailmode;
	$category = showCatName($row["catid"]);
	?>
	<article class="filmblock" data-product data-price="<?php echo (float)saleprice($row) ?>"<?php if($row["discountprice"] != 0) echo " data-sale" ?>>
		<?php productfields($row) ?>
		<div class="categoryname" hidden><?php echo esc($category) ?></div>
		<div class="searchtext" hidden><?php echo esc(strip_tags($row["content"])) ?></div>
		
		<div class="cardmedia">
			<a class="cardphoto" href="<?php echo producturl($row) ?>" tabindex="-1" aria-hidden="true">
				<img data-photo<?php if($thumbnailmode == "1") echo ' class="stretched"' ?> src="<?php echo $baseurl . esc(productimage($row)) ?>" alt="" loading="lazy">
				<?php savelabel($row) ?>
			</a>
			<button type="button" class="addbutton" aria-label="<?php echo uilang("Add to Cart") . ": " . esc($row["title"]) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.500l2.2 11h10l2-8H6.3"/><circle cx="9" cy="19" r="1.5"/><circle cx="16.5" cy="19" r="1.5"/></svg></button>
			<?php stepper() ?>
		</div>
		<div class="cardtext">
			<span class="vendor"><?php echo esc($category) ?></span>
			<div class="cardline">
				<h3 class="producttitle"><a href="<?php echo producturl($row) ?>"><?php echo esc($row["title"]) ?></a></h3>
				<div class="cardprice"><?php echo pricehtml($row) ?></div>
			</div>
			<div class="productoptions" hidden><?php echo esc($row["options"]) ?></div>
		</div>
		<?php speclist($row, 2) ?>
	</article>
	<?php
}

//A titled row of products that scrolls sideways
function productrow($title, $rows, $link){
	?>
	<section class="productrow homeonly">
		<div class="rowhead">
			<h2><?php echo esc($title) ?></h2>
			<div class="arrows">
				<button type="button" data-scroll="-1" aria-label="<?php echo uilang("Previous") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 7-5 5 5 5"/></svg></button>
				<button type="button" data-scroll="1" aria-label="<?php echo uilang("Next") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 7 5 5-5 5"/></svg></button>
			</div>
		</div>
		<div class="track">
			<?php
			foreach($rows as $row)
				productcard($row);
			?>
		</div>
		<a class="button outline viewall" href="<?php echo esc($link) ?>"><?php echo uilang("View all") ?><span class="visuallyhidden">: <?php echo esc($title) ?></span></a>
	</section>
	<?php
}

$arrowicon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$closeicon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>';

if($websitetitle == ""){
	?>
	Welcome! Open this page once again. If you still see this message, it means you did not set up the configuration correctly in config.php file.
	<?php
	exit;
}

$ishome = !isset($_GET["post"]);
$product = null;
$currentlogo = $logo != "" ? "pictures/" . $logo : "images/logo.png";

$title = $websitetitle;
$sharetitle = $websitetitle;
$sharetext = trim(strip_tags($about));
$sharepicture = $currentlogo;

if(!$ishome){
	$postid = mysqli_real_escape_string($connection, $_GET["post"]);
	$result = mysqli_query($connection, "SELECT * FROM $tableposts WHERE postid = '$postid'");
	if($result)
		$product = mysqli_fetch_assoc($result);
	if($product){
		$title = shorten_text($product["title"], 40, " ...", false) . " - " . $websitetitle;
		$sharetitle = $product["title"];
		$sharetext = summary($product["content"], 160);
		$sharepicture = $product["picture"] != "" ? "pictures/" . $product["picture"] : "images/defaultimg.jpg";
	}else{
		http_response_code(404);
	}
}else if(isset($_GET["category"])){
	$title = $_GET["category"] . " - " . $websitetitle;
}else if(isset($_GET["search"])){
	$title = $_GET["search"] . " - " . $websitetitle;
}

//Everything storefront.js needs to know about this store
$storesettings = array(
	"baseurl" => $baseurl,
	"storagekey" => $websitetitle,
	"currency" => plain($currencysymbol),
	"decimals" => $deccount,
	"whatsapp" => $adminwhatsapp,
	"ishome" => $ishome,
	"pagesize" => 24, //Products per page. Use a multiple of 12 to fill every row (4, 3 or 2 across).
	"labels" => array(
		"total" => uilang("Total"),
		"name" => uilang("Name"),
		"mobile" => uilang("Mobile"),
		"address" => uilang("Address"),
		"method" => uilang("Delivery Method"),
		"remove" => uilang("Remove"),
		"removeone" => uilang("Remove one"),
		"addone" => uilang("Add one"),
		"previouspage" => uilang("Previous page"),
		"allproducts" => uilang("All products"),
		"results" => uilang("Results for"),
		"products" => uilang("products"),
		"pause" => uilang("Pause slider"),
		"play" => uilang("Play slider"),
		"nextpage" => uilang("Next page"),
		"page" => uilang("Page"),
		"of" => uilang("of"),
	),
);

?>
<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<title><?php echo esc($title) ?></title>
		<meta http-equiv="Pragma" content="no-cache">
		<meta http-equiv="Expires" content="0">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<meta property="og:title" content="<?php echo esc($sharetitle) ?>">
		<meta property="og:description" content="<?php echo esc($sharetext) ?>">
		<meta property="og:image" content="<?php echo $baseurl . esc($sharepicture) ?>">
		<link rel="shortcut icon" href="<?php echo $baseurl ?>favicon.ico" type="image/x-icon">
		<link rel="icon" href="<?php echo $baseurl ?>favicon.ico" type="image/x-icon">
		<link rel="stylesheet" href="<?php echo $baseurl ?>assets/css/storefront.css?v=<?php echo filemtime(__DIR__ . "/assets/css/storefront.css") ?>">
		<?php if($ishome){ ?>
		<script>if(/(filtercat|search|page)=/.test(location.hash)) document.documentElement.classList.add("browsing")</script>
		<?php } ?>
	</head>
	<body<?php if($product) echo ' class="productpage"' ?>>
		<?php
		$categories = array();
		$result = mysqli_query($connection, "SELECT * FROM $tablecategories ORDER BY category ASC");
		if($result)
			$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);
		$whatsappurl = "https://wa.me/" . rawurlencode($adminwhatsapp);
		$navlimit = 7;
		?>
		<a class="skiplink" href="#main"><?php echo uilang("Skip to content") ?></a>
		
		<div class="announcement"><p><?php echo uilang("Order on WhatsApp: add products to your cart and send us your order") ?></p></div>
		
		<header class="topbar">
			<button type="button" class="iconbutton menubutton" id="menubutton" aria-haspopup="dialog" aria-label="<?php echo uilang("Menu") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h11M3 18h15"/></svg></button>
			
			<a class="brand" href="<?php echo $baseurl ?>">
				<img src="<?php echo $baseurl . esc($currentlogo) ?>" alt="">
				<span><?php echo esc($websitetitle) ?></span>
			</a>
			
			<nav class="mainnav" aria-label="<?php echo uilang("Categories") ?>">
				<?php foreach(array_slice($categories, 0, $navlimit) as $row){ ?>
				<a href="<?php echo categoryurl($row["category"]) ?>" data-category="<?php echo esc($row["category"]) ?>"<?php if($product && $row["id"] == $product["catid"]) echo ' class="current"' ?>><?php echo esc($row["category"]) ?></a>
				<?php } ?>
				<?php if(count($categories) > $navlimit){ ?>
				<details class="morenav">
					<summary><?php echo uilang("More") ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></summary>
					<div>
						<?php foreach(array_slice($categories, $navlimit) as $row){ ?>
						<a href="<?php echo categoryurl($row["category"]) ?>" data-category="<?php echo esc($row["category"]) ?>"><?php echo esc($row["category"]) ?></a>
						<?php } ?>
					</div>
				</details>
				<?php } ?>
			</nav>
			
			<div class="tools">
				<button type="button" class="iconbutton" id="searchbutton" aria-expanded="false" aria-controls="searchform" aria-label="<?php echo uilang("Search") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4 4"/></svg></button>
				<button type="button" class="iconbutton" id="cartbutton" aria-haspopup="dialog" aria-label="<?php echo uilang("Shopping Cart") ?>">
					<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4h2.500l2.2 11h10l2-8H6.3"/><circle cx="9" cy="19" r="1.5"/><circle cx="16.5" cy="19" r="1.5"/></svg>
					<span id="cartcount" aria-live="polite">0</span>
				</button>
			</div>
			
			<form class="searchbox" role="search" id="searchform" hidden>
				<input type="search" id="quicksearch" placeholder="<?php echo uilang("Search") ?>..." aria-label="<?php echo uilang("Search") ?>" autocomplete="off">
				<button type="submit" class="button"><?php echo uilang("Search") ?></button>
				<button type="button" class="iconbutton searchclose" aria-label="<?php echo uilang("Close") ?>"><?php echo $closeicon ?></button>
			</form>
		</header>
		
		<main id="main">
		<?php
		
		//Homepage. Categories, search results and later pages show only the product list; the parts marked "homeonly" are hidden.
		if($ishome){
			$products = array();
			$result = mysqli_query($connection, "SELECT * FROM $tableposts ORDER BY id DESC");
			if($result)
				$products = mysqli_fetch_all($result, MYSQLI_ASSOC);
			?>
			<section class="intro homeonly">
				<div class="introtext">
					<h1><?php echo esc($websitetitle) ?></h1>
					<?php if(trim((string)$about) != ""){ ?>
					<div class="about"><?php echo $about ?></div>
					<?php } ?>
					<div class="introbuttons">
						<a class="button" href="<?php echo $baseurl ?>#filtercat=all"><?php echo uilang("Shop all products") ?><?php echo $arrowicon ?></a>
						<a class="button outline" href="<?php echo $whatsappurl ?>" target="_blank" rel="noopener"><?php echo uilang("Chat on WhatsApp") ?></a>
					</div>
				</div>
				<?php if($enablerecentpostsliders && count($products) > 0){ ?>
				<div class="hero" role="region" aria-label="<?php echo uilang("New products") ?>">
					<div class="track">
						<?php foreach(array_slice($products, 0, 3) as $row){ ?>
						<a class="slide" href="<?php echo producturl($row) ?>">
							<img src="<?php echo $baseurl . esc(productimage($row)) ?>" alt="">
							<span class="slidetext">
								<span class="vendor"><?php echo uilang("New") ?></span>
								<strong><?php echo esc($row["title"]) ?></strong>
								<span><?php echo pricehtml($row) ?></span>
							</span>
						</a>
						<?php } ?>
					</div>
					<div class="arrows">
						<button type="button" class="pausebutton" aria-label="<?php echo uilang("Pause slider") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="pauseicon" d="M9 6v12M15 6v12"/><path class="playicon" d="m9 6 9 6-9 6V6Z"/></svg></button>
						<button type="button" data-scroll="-1" aria-label="<?php echo uilang("Previous") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 7-5 5 5 5"/></svg></button>
						<button type="button" data-scroll="1" aria-label="<?php echo uilang("Next") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m10 7 5 5-5 5"/></svg></button>
					</div>
				</div>
				<?php } ?>
			</section>
			<?php
			
			//Rows of discounted products and of the categories with the most products
			$deals = array();
			$bycategory = array();
			foreach($products as $row){
				if($row["discountprice"] != 0 && $row["discountprice"] < $row["normalprice"])
					$deals[] = $row;
				$bycategory[$row["catid"]][] = $row;
			}
			if(count($deals) >= 3)
				productrow(uilang("Deals"), array_slice($deals, 0, 10), $baseurl . "#filtercat=all&sale=1");
			
			uasort($bycategory, function($a, $b){
				return count($b) - count($a);
			});
			$categorynames = array_column($categories, "category", "id");
			$rowsshown = 0;
			foreach($bycategory as $catid => $rows){
				if($rowsshown == 3 || count($rows) < 4)
					break;
				if(!isset($categorynames[$catid]))
					continue;
				productrow($categorynames[$catid], array_slice($rows, 0, 10), categoryurl($categorynames[$catid]));
				$rowsshown++;
			}
			
			if(count($categories) > 1){
				?>
				<div class="marquee homeonly" aria-hidden="true"><div>
					<?php
					for($n = 0; $n < 2; $n++){
						echo "<span>";
						for($m = 0; $m < max(1, ceil(8 / count($categories))); $m++)
							foreach($categories as $row)
								echo esc($row["category"]) . " <i></i> ";
						echo "</span>";
					}
					?>
				</div></div>
				<?php
			}
			?>
			
			<section class="collection" id="collection">
				<div class="collectionhead">
					<div class="watermark" aria-hidden="true"></div>
					<nav class="breadcrumbs" aria-label="<?php echo uilang("Breadcrumbs") ?>">
						<a href="<?php echo $baseurl ?>"><?php echo uilang("Home") ?></a>
						<a href="<?php echo $baseurl ?>#filtercat=all"><?php echo uilang("All products") ?></a>
						<span id="crumb"></span>
					</nav>
					<h2 id="collectiontitle"><?php echo uilang("All products") ?></h2>
				</div>
				
				<div class="toolbar">
					<button type="button" class="button outline" id="filterbutton" aria-expanded="false" aria-controls="filters"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8h9M18 8h3M3 16h3M12 16h9"/><circle cx="15" cy="8" r="3"/><circle cx="9" cy="16" r="3"/></svg><?php echo uilang("Filters") ?><span id="filtercount" hidden></span></button>
					<p class="found" role="status"></p>
					<label class="sort"><span><?php echo uilang("Sort by") ?>:</span>
						<select id="sort">
							<option value=""><?php echo uilang("Newest first") ?></option>
							<option value="low"><?php echo uilang("Price, low to high") ?></option>
							<option value="high"><?php echo uilang("Price, high to low") ?></option>
							<option value="name"><?php echo uilang("Name, A to Z") ?></option>
						</select>
					</label>
				</div>
				<form id="filters" hidden>
					<div class="field"><label for="filtercategory"><?php echo uilang("Category") ?></label>
						<select id="filtercategory">
							<option value=""><?php echo uilang("All products") ?></option>
							<?php foreach($categories as $row){ ?>
							<option value="<?php echo esc($row["category"]) ?>"><?php echo esc($row["category"]) ?></option>
							<?php } ?>
						</select>
					</div>
					<div class="field"><label for="minprice"><?php echo uilang("Lowest price") ?></label><input type="number" id="minprice" min="0" step="any" inputmode="decimal"></div>
					<div class="field"><label for="maxprice"><?php echo uilang("Highest price") ?></label><input type="number" id="maxprice" min="0" step="any" inputmode="decimal"></div>
					<label class="check"><input type="checkbox" id="saleonly"> <?php echo uilang("On sale only") ?></label>
					<button type="button" class="textbutton" id="clearfilters"><?php echo uilang("Clear filters") ?></button>
				</form>
				
				<div class="products" id="allproducts" tabindex="-1" role="region" aria-label="<?php echo uilang("Products") ?>">
					<?php
					foreach($products as $row)
						productcard($row);
					?>
				</div>
				<p id="noproducts"<?php if(count($products) > 0) echo ' style="display: none;"' ?>><?php echo count($products) > 0 ? uilang("Nothing found") : uilang("There is no post published") ?></p>
				
				<!-- Filled in by storefront.js -->
				<nav class="pager" aria-label="<?php echo uilang("Pages") ?>" hidden></nav>
				<p class="pagersummary" hidden></p>
			</section>
			<?php
		
		//Product page
		}else{
			if(!$product){
				?>
				<div class="notfound">
					<h1><?php echo uilang("Nothing found") ?></h1>
					<a class="button" href="<?php echo $baseurl ?>"><?php echo uilang("Back to Shop") ?><?php echo $arrowicon ?></a>
				</div>
				<?php
			}else{
				$category = showCatName($product["catid"]);
				$photos = array(productimage($product));
				foreach(explode(",", (string)$product["moreimages"]) as $photo){
					if(trim($photo) != "")
						$photos[] = trim($photo);
				}
				?>
				<nav class="breadcrumbs" aria-label="<?php echo uilang("Breadcrumbs") ?>">
					<a href="<?php echo $baseurl ?>"><?php echo uilang("Home") ?></a>
					<a href="<?php echo categoryurl($category) ?>"><?php echo esc($category) ?></a>
					<span><?php echo esc($product["title"]) ?></span>
				</nav>
				<article class="product" data-product data-id="<?php echo esc($product["postid"]) ?>" data-url="<?php echo producturl($product) ?>">
					<?php productfields($product) ?>
					
					<div class="gallery">
						<button type="button" class="galleryphoto" id="openphoto" aria-haspopup="dialog" aria-label="<?php echo uilang("Enlarge photo") ?>">
							<img data-photo id="mainphoto" src="<?php echo $baseurl . esc($photos[0]) ?>" alt="<?php echo esc($product["title"]) ?>">
							<?php savelabel($product) ?>
							<span class="enlarge" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 5h5v5M19 5l-6 6M10 19H5v-5M5 19l6-6"/></svg></span>
						</button>
						<?php if(count($photos) > 1){ ?>
						<div class="thumbs">
							<?php foreach($photos as $n => $photo){ ?>
							<button type="button" class="thumb" aria-label="<?php echo uilang("Photo") . " " . ($n + 1) ?>" aria-current="<?php echo $n == 0 ? "true" : "false" ?>"><img src="<?php echo $baseurl . esc($photo) ?>" alt=""></button>
							<?php } ?>
						</div>
						<?php } ?>
					</div>
					
					<div class="productinfo">
						<a class="vendor" href="<?php echo categoryurl($category) ?>"><?php echo esc($category) ?></a>
						<h1><?php echo esc($product["title"]) ?></h1>
						<div class="mainprice"><?php echo pricehtml($product) ?></div>
						<?php speclist($product, 4) ?>
						<div class="productoptions" hidden><?php echo esc($product["options"]) ?></div>
						
						<div class="buybar">
							<button type="button" class="button addbutton"><?php echo uilang("Add to Cart") ?> <span aria-hidden="true">&ndash;</span> <span class="thiscurrentpricedisplay"><?php echo money(saleprice($product)) ?></span></button>
							<?php stepper() ?>
							<button type="button" class="button outline buynow"><?php echo uilang("Buy it now") ?></button>
							<button type="button" class="button outline viewcart" style="display: none;"><?php echo uilang("View cart") ?></button>
						</div>
						<p class="buynote"><?php echo uilang("You complete your order with us on WhatsApp") ?></p>
						
						<?php if(trim((string)$product["content"]) != ""){ ?>
						<details class="descriptionbox" open>
							<summary><?php echo uilang("Description") ?><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></summary>
							<div class="description"><?php echo $product["content"] ?></div>
						</details>
						<?php } ?>
						
						<?php if($enablepublishdate){ ?>
						<p class="posted"><?php echo uilang("Posted") ?> <?php echo date("d-m-Y", (int)($product["time"] / 1000)) ?></p>
						<?php } ?>
						
						<?php if(!empty($sharebuttonsoption)){ ?>
						<div class="sharelist"><?php showSharer(producturl($product), $websitetitle, $sharebuttonsoption) ?></div>
						<?php } ?>
						
						<?php if($enablefacebookcomment){ ?>
						<div class="comments">
							<div id="fb-root"></div>
							<script async defer crossorigin="anonymous" src="https://connect.facebook.net/en_US/sdk.js#xfbml=1&amp;version=v5.0&amp;appId=569420283509636&amp;autoLogAppEvents=1"></script>
							<div class="fb-comments" data-href="<?php echo $baseurl ?>?post/<?php echo esc($product["postid"]) ?>" data-width="100%" data-numposts="14"></div>
						</div>
						<?php } ?>
					</div>
				</article>
				<?php
			}
			
			$result = mysqli_query($connection, "SELECT * FROM $tableposts WHERE postid <> '$postid' ORDER BY RAND() LIMIT 4");
			if($result && mysqli_num_rows($result) > 0){
				?>
				<h2 class="sectiontitle"><?php echo uilang("You may like:") ?></h2>
				<section class="products suggestions">
					<?php
					while($row = mysqli_fetch_assoc($result))
						productcard($row);
					?>
				</section>
				<?php
			}
		}
		?>
		
			<ul class="services">
				<li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.4-4A8 8 0 1 1 8.5 19L4 20Z"/></svg><div><strong><?php echo uilang("Order on WhatsApp") ?></strong><p><?php echo uilang("Fill your cart and send it to us as a message") ?></p></div></li>
				<li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 4.500v9L12 21l-8-4.500v-9L12 3ZM4 7.500l8 4.5 8-4.500M12 12v9"/></svg><div><strong><?php echo uilang("Delivery or pick-up") ?></strong><p><?php echo uilang("Choose how you want to get your order in the cart") ?></p></div></li>
				<li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 14v-2a7 7 0 0 1 14 0v2M5 13h2v5H5zM17 13h2v5h-2zM18 18c0 2-2 3-5 3"/></svg><div><strong><?php echo uilang("Talk to us") ?></strong><p><?php echo uilang("Ask about any product before you buy") ?></p></div></li>
			</ul>
		</main>
		
		<footer class="sitefooter">
			<div class="footcolumns">
				<div>
					<strong class="footbrand"><?php echo esc($websitetitle) ?></strong>
					<div class="about"><?php echo $about ?></div>
				</div>
				<?php if(count($categories) > 0){ ?>
				<nav aria-label="<?php echo uilang("Shop") ?>">
					<h2><?php echo uilang("Shop") ?></h2>
					<?php foreach(array_slice($categories, 0, 8) as $row){ ?>
					<a href="<?php echo categoryurl($row["category"]) ?>"><?php echo esc($row["category"]) ?></a>
					<?php } ?>
					<a href="<?php echo $baseurl ?>#filtercat=all"><?php echo uilang("All products") ?></a>
				</nav>
				<?php } ?>
				<div>
					<h2><?php echo uilang("Contact") ?></h2>
					<a href="<?php echo $whatsappurl ?>" target="_blank" rel="noopener">WhatsApp: +<?php echo esc(ltrim($adminwhatsapp, "+")) ?></a>
				</div>
			</div>
			<p class="copyright">© <?php echo date("Y"); ?> <?php echo esc($websitetitle) ?>. All rights reserved.</p>
		</footer>
		
		<dialog id="menu" class="drawer" aria-label="<?php echo uilang("Menu") ?>">
			<div class="drawerhead"><strong><?php echo esc($websitetitle) ?></strong><button type="button" class="roundbutton" data-close aria-label="<?php echo uilang("Close") ?>"><?php echo $closeicon ?></button></div>
			<nav>
				<a href="<?php echo $baseurl ?>#filtercat=all"><?php echo uilang("All products") ?></a>
				<?php foreach($categories as $row){ ?>
				<a href="<?php echo categoryurl($row["category"]) ?>"><?php echo esc($row["category"]) ?></a>
				<?php } ?>
				<a href="<?php echo $whatsappurl ?>" target="_blank" rel="noopener"><?php echo uilang("Chat on WhatsApp") ?></a>
			</nav>
		</dialog>
		
		<dialog id="cartui" class="drawer" aria-label="<?php echo uilang("Shopping Cart") ?>">
			<div class="cartpanel">
				<div class="drawerhead">
					<div class="carttabs" role="tablist">
						<button type="button" role="tab" id="carttab" aria-controls="cartview" aria-selected="true"><?php echo uilang("Cart") ?><sup id="carttabcount">0</sup></button>
						<button type="button" role="tab" id="viewedtab" aria-controls="viewedview" aria-selected="false" tabindex="-1"><?php echo uilang("Recently viewed") ?></button>
					</div>
					<button type="button" class="roundbutton" data-close aria-label="<?php echo uilang("Close") ?>"><?php echo $closeicon ?></button>
				</div>
				
				<div class="cartview" id="cartview" role="tabpanel" aria-labelledby="carttab">
					<div class="cartbody">
						<div class="cartempty">
							<p><?php echo uilang("Your cart is empty") ?></p>
							<button type="button" class="button" data-close><?php echo uilang("Back to Shop") ?></button>
						</div>
						<div class="cartfilled">
							<ul id="cartitems"></ul>
							<button type="button" class="textbutton clearcart"><?php echo uilang("Clear Cart") ?></button>
							
							<form id="orderform" novalidate>
								<h3><?php echo uilang("Contact Information") ?></h3>
								<?php
								$fields = array(
									array("cdname", "Name", "text", "name"),
									array("cdmobile", "Mobile", "tel", "tel"),
									array("cdaddress", "Delivery Address", "text", "street-address"),
								);
								foreach($fields as $field){
									?>
									<div class="field">
										<label for="<?php echo $field[0] ?>"><?php echo uilang($field[1]) ?></label>
										<input id="<?php echo $field[0] ?>" type="<?php echo $field[2] ?>" autocomplete="<?php echo $field[3] ?>" required aria-describedby="<?php echo $field[0] ?>error">
										<p class="fielderror" id="<?php echo $field[0] ?>error" hidden><?php echo uilang("Please fill this in") ?></p>
									</div>
									<?php
								}
								?>
								<div class="field">
									<label for="cdmethod"><?php echo uilang("Delivery Method") ?></label>
									<select id="cdmethod"><option>Take Away</option><option>Home Delivery</option><option>Dining</option></select>
								</div>
								<div class="field">
									<label for="cartordernotes"><?php echo uilang("Order Notes") ?></label>
									<textarea id="cartordernotes" rows="3"></textarea>
								</div>
							</form>
						</div>
					</div>
					
					<div class="cartfoot">
						<div class="carttotal"><span><?php echo uilang("Total") ?></span><strong class="price" id="carttotal" aria-live="polite"></strong></div>
						<button type="submit" form="orderform" class="button"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20l1.4-4A8 8 0 1 1 8.5 19L4 20Z"/></svg><?php echo uilang("Order on WhatsApp") ?></button>
					</div>
				</div>
				
				<div id="viewedview" role="tabpanel" aria-labelledby="viewedtab" hidden>
					<p class="viewedempty"><?php echo uilang("Products you open will show up here") ?></p>
					<ul id="vieweditems"></ul>
				</div>
			</div>
		</dialog>
		
		<?php if($product){ ?>
		<dialog id="photoviewer" aria-label="<?php echo uilang("Photo") ?>">
			<button type="button" class="roundbutton" data-close aria-label="<?php echo uilang("Close") ?>"><?php echo $closeicon ?></button>
			<img src="" alt="<?php echo esc($product["title"]) ?>">
		</dialog>
		<?php } ?>
		
		<script>var store = <?php echo json_encode($storesettings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
		<script src="<?php echo $baseurl ?>jquery.min.js"></script>
		<script src="<?php echo $baseurl ?>somefunctions.js"></script>
		<script src="<?php echo $baseurl ?>assets/js/storefront.js?v=<?php echo filemtime(__DIR__ . "/assets/js/storefront.js") ?>"></script>
	</body>
</html>
