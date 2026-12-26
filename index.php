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

//"Add to Cart", which turns into - 1 + once the product is in the cart
function buybuttons(){
	?>
	<button type="button" class="addbutton"><?php echo uilang("Add to Cart") ?></button>
	<div class="stepper" role="group" aria-label="<?php echo uilang("Quantity") ?>" style="display: none;">
		<button type="button" class="stepdown" aria-label="<?php echo uilang("Remove one") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12"/></svg></button>
		<span class="stepcount" aria-live="polite">1</span>
		<button type="button" class="stepup" aria-label="<?php echo uilang("Add one") ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 12h12M12 6v12"/></svg></button>
	</div>
	<?php
}

function productcard($row, $wide = false){
	global $baseurl, $thumbnailmode;
	?>
	<article class="filmblock<?php if($wide) echo " wide" ?>" data-product>
		<?php productfields($row) ?>
		<div class="categoryname" hidden><?php echo esc(showCatName($row["catid"])) ?></div>
		<div class="searchtext" hidden><?php echo esc(strip_tags($row["content"])) ?></div>
		
		<a class="cardphoto" href="<?php echo producturl($row) ?>" tabindex="-1" aria-hidden="true">
			<img data-photo<?php if($thumbnailmode == "1") echo ' class="stretched"' ?> src="<?php echo $baseurl . esc(productimage($row)) ?>" alt="" loading="lazy">
			<?php if($row["discountprice"] != 0){ ?><span class="sale"><?php echo uilang("Sale") ?></span><?php } ?>
		</a>
		<div class="cardtext">
			<h2 class="producttitle"><a href="<?php echo producturl($row) ?>"><?php echo esc($row["title"]) ?></a></h2>
			<?php if($wide){ ?><p class="cardsummary"><?php echo esc(summary($row["content"], 160)) ?></p><?php } ?>
			<div class="cardprice"><?php echo pricehtml($row) ?></div>
			<div class="productoptions" hidden><?php echo esc($row["options"]) ?></div>
			<?php buybuttons() ?>
		</div>
	</article>
	<?php
}

$arrowicon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>';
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
	"pagesize" => 24, //Products per page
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
		<?php if($ishome){ ?>
		<link rel="stylesheet" href="<?php echo $baseurl ?>slick/slick.css">
		<?php } ?>
		<link rel="stylesheet" href="<?php echo $baseurl ?>assets/css/storefront.css?v=<?php echo filemtime(__DIR__ . "/assets/css/storefront.css") ?>">
	</head>
	<body<?php if($product) echo ' class="productpage"' ?>>
		<header class="topbar">
			<a class="brand" href="<?php echo $baseurl ?>">
				<img src="<?php echo $baseurl . esc($currentlogo) ?>" alt="">
				<?php echo $ishome ? "<h1>" . esc($websitetitle) . "</h1>" : "<span>" . esc($websitetitle) . "</span>" ?>
			</a>
			<form class="searchbox" role="search" id="searchform">
				<input type="search" id="quicksearch" placeholder="<?php echo uilang("Search") ?>..." aria-label="<?php echo uilang("Search") ?>" autocomplete="off">
				<button type="<?php echo $ishome ? "button" : "submit" ?>" class="searchclear" aria-label="<?php echo $ishome ? uilang("Clear search") : uilang("Search") ?>">
					<svg class="icon-search" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>
					<svg class="icon-clear" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>
				</button>
			</form>
			<button type="button" id="cartbutton" aria-haspopup="dialog" aria-label="<?php echo uilang("Shopping Cart") ?>">
				<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l1 12H4L5 8Z"/><path d="M8.5 10.5V7a3.5 3.5 0 0 1 7 0v3.5"/></svg>
				<span id="cartcount" aria-live="polite">0</span>
			</button>
		</header>
		
		<main>
		<?php
		
		$categories = array();
		$result = mysqli_query($connection, "SELECT * FROM $tablecategories ORDER BY category ASC");
		if($result)
			$categories = mysqli_fetch_all($result, MYSQLI_ASSOC);
		
		//Homepage
		if($ishome){
			if($enablerecentpostsliders){
				$newest = array();
				$result = mysqli_query($connection, "SELECT * FROM $tableposts ORDER BY id DESC LIMIT 5");
				if($result)
					$newest = mysqli_fetch_all($result, MYSQLI_ASSOC);
				$slides = array_slice($newest, 0, 3);
				$sidetiles = array_slice($newest, 3);
				
				if(count($slides) > 0){
					?>
					<section class="hero<?php if(count($sidetiles) == 0) echo " hero-wide" ?>" aria-label="<?php echo uilang("New products") ?>">
						<div class="tile heroslider">
							<div class="ring" aria-hidden="true">
								<svg viewBox="0 0 200 200"><circle class="ringglow" cx="100" cy="100" r="99" pathLength="100"/><circle class="ringline" cx="100" cy="100" r="99" pathLength="100"/></svg>
							</div>
							<div id="firstthree">
								<?php
								foreach($slides as $row){
									?>
									<div>
										<article class="slide">
											<div class="slidetext">
												<span class="tag"><?php echo esc(showCatName($row["catid"])) ?></span>
												<h2><?php echo esc($row["title"]) ?></h2>
												<p><?php echo esc(summary($row["content"], 110)) ?></p>
												<div class="slideprice"><?php echo pricehtml($row) ?></div>
												<a class="cta" href="<?php echo $baseurl ?>?post=<?php echo urlencode($row["postid"]) ?>"><?php echo uilang("View product") ?><span><?php echo $arrowicon ?></span></a>
											</div>
											<div class="slidephoto"><img src="<?php echo $baseurl . esc(productimage($row)) ?>" alt=""></div>
										</article>
									</div>
									<?php
								}
								?>
							</div>
							<?php if(count($slides) > 1){ ?>
							<div class="stops" data-count="<?php echo count($slides) ?>">
								<?php foreach($slides as $n => $row){ ?>
								<button type="button" class="stop" aria-label="<?php echo esc($row["title"]) ?>" aria-current="<?php echo $n == 0 ? "true" : "false" ?>"></button>
								<?php } ?>
								<span class="knob" aria-hidden="true">01</span>
							</div>
							<?php } ?>
						</div>
						<?php if(count($sidetiles) > 0){ ?>
						<div class="sidetiles">
							<?php foreach($sidetiles as $row){ ?>
							<a class="tile sidetile" href="<?php echo $baseurl ?>?post=<?php echo urlencode($row["postid"]) ?>">
								<img src="<?php echo $baseurl . esc(productimage($row)) ?>" alt="">
								<span class="roundarrow"><?php echo $arrowicon ?></span>
								<div class="sidetext">
									<h2><?php echo esc($row["title"]) ?></h2>
									<div><?php echo pricehtml($row) ?></div>
								</div>
							</a>
							<?php } ?>
						</div>
						<?php } ?>
					</section>
					<?php
				}
			}
			?>
			
			<nav class="categories" aria-label="<?php echo uilang("Categories") ?>">
				<button type="button" class="pill active" aria-pressed="true" data-category=""><?php echo uilang("All") ?></button>
				<?php foreach($categories as $row){ ?>
				<button type="button" class="pill" aria-pressed="false" data-category="<?php echo esc($row["category"]) ?>"><?php echo esc($row["category"]) ?></button>
				<?php } ?>
			</nav>
			
			<section class="products" id="allproducts" tabindex="-1" aria-label="<?php echo uilang("Products") ?>">
				<?php
				$productcount = 0;
				$sincewide = 1;
				$result = mysqli_query($connection, "SELECT * FROM $tableposts ORDER BY id DESC");
				while($result && $row = mysqli_fetch_assoc($result)){
					//Discounted products get a double-width card, at most one in every five and never first, where it would repeat the hero
					$wide = $row["discountprice"] != 0 && $sincewide >= 4;
					$sincewide = $wide ? 0 : $sincewide + 1;
					productcard($row, $wide);
					$productcount++;
				}
				?>
				<p id="noproducts" role="status"<?php if($productcount > 0) echo ' style="display: none;"' ?>><?php echo $productcount > 0 ? uilang("Nothing found") : uilang("There is no post published") ?></p>
			</section>
			
			<!-- Filled in by storefront.js -->
			<nav class="pager" aria-label="<?php echo uilang("Pages") ?>" hidden></nav>
			<p class="pagersummary" role="status" hidden></p>
			<?php
		
		//Product page
		}else{
			?>
			<nav class="categories" aria-label="<?php echo uilang("Categories") ?>">
				<a class="pill" href="<?php echo $baseurl ?>#filtercat=all"><?php echo uilang("All") ?></a>
				<?php foreach($categories as $row){ ?>
				<a class="pill<?php if($product && $row["id"] == $product["catid"]) echo " current" ?>" href="<?php echo $baseurl ?>#filtercat=<?php echo rawurlencode(plain($row["category"])) ?>"><?php echo esc($row["category"]) ?></a>
				<?php } ?>
			</nav>
			<?php
			if(!$product){
				?>
				<div class="tile notfound">
					<h1><?php echo uilang("Nothing found") ?></h1>
					<a class="cta" href="<?php echo $baseurl ?>"><?php echo uilang("Back to Shop") ?><span><?php echo $arrowicon ?></span></a>
				</div>
				<?php
			}else{
				$photos = array(productimage($product));
				foreach(explode(",", (string)$product["moreimages"]) as $photo){
					if(trim($photo) != "")
						$photos[] = trim($photo);
				}
				?>
				<article class="product" data-product>
					<?php productfields($product) ?>
					
					<div class="gallerycolumn">
						<div class="tile gallery">
							<div class="ring" aria-hidden="true">
								<svg viewBox="0 0 200 200"><circle class="ringglow" cx="100" cy="100" r="99" pathLength="100"/><circle class="ringline" cx="100" cy="100" r="99" pathLength="100"/></svg>
							</div>
							<button type="button" class="galleryphoto" id="openphoto" aria-haspopup="dialog" aria-label="<?php echo uilang("Enlarge photo") ?>">
								<img data-photo id="mainphoto" src="<?php echo $baseurl . esc($photos[0]) ?>" alt="<?php echo esc($product["title"]) ?>">
								<?php if($product["discountprice"] != 0){ ?><span class="sale"><?php echo uilang("Sale") ?></span><?php } ?>
							</button>
							<?php if(count($photos) > 1){ ?>
							<div class="stops" aria-hidden="true"><span class="knob">01</span></div>
							<div class="thumbs">
								<?php foreach($photos as $n => $photo){ ?>
								<button type="button" class="thumb" aria-label="<?php echo uilang("Photo") . " " . ($n + 1) ?>" aria-current="<?php echo $n == 0 ? "true" : "false" ?>"><img src="<?php echo $baseurl . esc($photo) ?>" alt=""></button>
								<?php } ?>
							</div>
							<?php } ?>
						</div>
					</div>
					
					<div class="productinfo">
						<a class="tag" href="<?php echo $baseurl ?>#filtercat=<?php echo rawurlencode(plain(showCatName($product["catid"]))) ?>"><?php echo esc(showCatName($product["catid"])) ?></a>
						<h1><?php echo esc($product["title"]) ?></h1>
						<div class="slideprice"><?php echo pricehtml($product) ?></div>
						<div class="productoptions" hidden><?php echo esc($product["options"]) ?></div>
						
						<div class="buybar">
							<div class="buybarprice" aria-hidden="true"><span class="price thiscurrentpricedisplay"><?php echo money(saleprice($product)) ?></span></div>
							<?php buybuttons() ?>
							<button type="button" class="viewcart" style="display: none;"><?php echo uilang("View cart") ?></button>
						</div>
						
						<div class="description"><?php echo $product["content"] ?></div>
						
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
		</main>
		
		<footer class="tile sitefooter">
			<div>
				<strong><?php echo esc($websitetitle) ?></strong>
				<div class="about"><?php echo $about ?></div>
			</div>
			<span>© <?php echo date("Y"); ?> <?php echo esc($websitetitle) ?>. All rights reserved.</span>
		</footer>
		
		<dialog id="cartui" aria-labelledby="carttitle">
			<div class="cartpanel">
				<div class="carthead">
					<h2 id="carttitle"><?php echo uilang("Shopping Cart") ?></h2>
					<button type="button" class="roundbutton" data-close aria-label="<?php echo uilang("Close") ?>"><?php echo $closeicon ?></button>
				</div>
				
				<div class="cartbody">
					<div class="cartempty">
						<p><?php echo uilang("Your cart is empty") ?></p>
						<button type="button" class="cta" data-close><?php echo uilang("Back to Shop") ?><span><?php echo $arrowicon ?></span></button>
					</div>
					<div class="cartfilled">
						<ul id="cartitems"></ul>
						<button type="button" class="clearcart"><?php echo uilang("Clear Cart") ?></button>
						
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
					<svg class="cartarc" viewBox="0 0 100 20" preserveAspectRatio="none" aria-hidden="true"><path class="arcfill" d="M0 20Q50-16 100 20Z"/><path class="arcglow" d="M0 20Q50-16 100 20"/><path class="arcline" d="M0 20Q50-16 100 20"/></svg>
					<div class="carttotal"><span><?php echo uilang("Total") ?></span><strong class="price" id="carttotal" aria-live="polite"></strong></div>
					<button type="submit" form="orderform" class="cta"><?php echo uilang("Order on WhatsApp") ?><span><?php echo $arrowicon ?></span></button>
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
		<?php if($ishome){ ?>
		<script src="<?php echo $baseurl ?>slick/slick.min.js"></script>
		<?php } ?>
		<script src="<?php echo $baseurl ?>somefunctions.js"></script>
		<script src="<?php echo $baseurl ?>assets/js/storefront.js?v=<?php echo filemtime(__DIR__ . "/assets/js/storefront.js") ?>"></script>
	</body>
</html>
