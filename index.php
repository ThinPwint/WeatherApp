<?php
// --- Backend Logic ---
$city = isset($_GET['city']) ? htmlspecialchars(trim($_GET['city'])) : "Yankin";
$region = isset($_GET['region']) ? htmlspecialchars(trim($_GET['region'])) : "Yangon";
$countryInput = isset($_GET['country']) ? strtoupper(htmlspecialchars(trim($_GET['country']))) : "MM";
$apiKey = "58e155ffdaa290531c08b1ccf2e871b5";

// နိုင်ငံရွေးချိန်မှာ dropdown value က country code (ISO2) ဖြစ်သည်
$countryNames = [
    'MM' => 'Myanmar', 'TH' => 'Thailand', 'SG' => 'Singapore', 'MY' => 'Malaysia',
    'ID' => 'Indonesia', 'VN' => 'Vietnam', 'LA' => 'Laos', 'KH' => 'Cambodia',
    'PH' => 'Philippines', 'BD' => 'Bangladesh', 'IN' => 'India', 'CN' => 'China',
    'JP' => 'Japan', 'KR' => 'South Korea', 'TW' => 'Taiwan', 'HK' => 'Hong Kong',
    'AU' => 'Australia', 'NZ' => 'New Zealand', 'US' => 'United States', 'CA' => 'Canada',
    'GB' => 'United Kingdom', 'DE' => 'Germany', 'FR' => 'France', 'IT' => 'Italy',
    'ES' => 'Spain', 'NL' => 'Netherlands', 'CH' => 'Switzerland', 'AT' => 'Austria',
    'SE' => 'Sweden', 'NO' => 'Norway', 'DK' => 'Denmark', 'FI' => 'Finland',
    'PL' => 'Poland', 'RU' => 'Russia', 'UA' => 'Ukraine', 'TR' => 'Turkey',
    'AE' => 'United Arab Emirates', 'SA' => 'Saudi Arabia', 'EG' => 'Egypt',
    'ZA' => 'South Africa', 'BR' => 'Brazil', 'MX' => 'Mexico', 'AR' => 'Argentina',
];
uksort($countryNames, function ($a, $b) use ($countryNames) {
    if ($a === 'MM') return -1;
    if ($b === 'MM') return 1;
    return strcasecmp($countryNames[$a], $countryNames[$b]);
});
if ($countryInput === '' || !isset($countryNames[$countryInput])) {
    $countryInput = 'MM';
}

$isSearch = isset($_GET['city']) || isset($_GET['country']);

function fetchWeatherData(array $queries, string $apiKey): ?array
{
    foreach ($queries as $query) {
        $apiUrl = 'https://api.openweathermap.org/data/2.5/weather?q=' . urlencode($query)
            . '&appid=' . $apiKey . '&units=metric';

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        $response = curl_exec($ch);
        curl_close($ch);

        if ($response === false) {
            continue;
        }

        $data = json_decode($response, true);
        if (is_array($data) && (int)($data['cod'] ?? 0) === 200) {
            return $data;
        }
    }

    return null;
}

// ပထမဆုံး ဖွင့်ချိန် — Yankin default ရာသီဥတု (မအောင်မြင်ရင် Yangon,MM သို့ fallback)
if ($isSearch) {
    $searchQueries = array_unique(array_filter([
        implode(',', [$city, $countryInput]),
        implode(',', [$city, $region, $countryInput]),
    ]));
    $weatherData = fetchWeatherData($searchQueries, $apiKey);
} else {
    $weatherData = fetchWeatherData(['Yankin,MM', 'Yankin,Yangon,MM', 'Yangon,MM'], $apiKey);
}

// --- Validation ---
$isValidMatch = true;
$displayErrorMessage = '';

if ($weatherData !== null) {
    $apiCountry = strtoupper($weatherData['sys']['country'] ?? '');

    // User က ရှာဖွေမှသာ နိုင်ငံ code တိုက်စစ်မည်
    if ($isSearch && $countryInput !== '' && $countryInput !== $apiCountry) {
        $isValidMatch = false;
        $displayErrorMessage = "The location '<strong>{$city}</strong>' was not found in '<strong>{$countryInput}</strong>'.";
    }
} else {
    $displayErrorMessage = $isSearch
        ? 'City not found'
        : 'Yankin weather not found.Check your internet connection or API key';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Weather App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #b1c8dd; font-family: 'Segoe UI', sans-serif; }
        .weather-card { max-width: 450px; margin: 30px auto; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); background: white; overflow: hidden; }
        .weather-header { background: linear-gradient(135deg, #618aa5 0%, #618aa5 100%); color: white; padding: 30px; text-align: center; }
        .temp { font-size: 3.5rem; font-weight: bold; }
        .details { padding: 20px; }
        .info-row { display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #eee; }
        .search-container { max-width: 450px; margin: 50px auto 0; }
        .search-container .card { display: flex; flex-direction: column; align-items: center; }
        .form-fields { width: 100%; max-width: 320px; margin: 0 auto; }
        .form-fields .form-label { display: block; text-align: center; }
        .form-fields .form-control,
        .form-fields .form-select,
        .form-fields .btn-search {
            width: 100%;
            text-align: center;
        }
        .btn-search { background-color: #618aa5 !important; color: white !important; border: none; padding: 12px; border-radius: 8px; transition: 0.3s; }
        .btn-search:hover { background-color: #618aa5 !important; transform: scale(1.02); }
    </style>
</head>
<body>

<div class="container">
    <div class="search-container">
        <form action="" method="GET" class="card p-4 shadow-sm border-0">
            <h5 class="text-center mb-3 fw-bold text-dark">Weather Search</h5>
            <div class="form-fields">
                <div class="mb-2">
                    <label class="form-label small fw-bold text-muted">City</label>
                    <input type="text" name="city" class="form-control" placeholder="e.g. Yankin" value="<?php echo $city; ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-muted" for="countrySelect">Country</label>
                    <select id="countrySelect" name="country" class="form-select" autocomplete="country" required>
                        <?php foreach ($countryNames as $code => $label): ?>
                            <option value="<?php echo htmlspecialchars($code); ?>"<?php echo $countryInput === $code ? ' selected' : ''; ?>><?php echo htmlspecialchars($label . ' (' . $code . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mt-3">
                    <button class="btn btn-search fw-bold" type="submit">Check Weather</button>
                </div>
            </div>
        </form>
    </div>

    <div class="weather-card">
        <?php if ($isValidMatch && $weatherData !== null): ?>
            <div class="weather-header">
                <h3 class="mb-0 fw-bold"><?php echo $weatherData['name']; ?></h3>
                <p class="mb-2"><?php echo $weatherData['sys']['country']; ?></p>
                <div class="temp"><?php echo round($weatherData['main']['temp']); ?>°C</div>
                <p class="text-capitalize opacity-75 mb-0"><?php echo $weatherData['weather'][0]['description']; ?></p>
            </div>
            <div class="details">
                <div class="info-row"><span class="text-muted">Humidity</span><strong><?php echo $weatherData['main']['humidity']; ?>%</strong></div>
                <div class="info-row"><span class="text-muted">Wind Speed</span><strong><?php echo $weatherData['wind']['speed']; ?> m/s</strong></div>
                <div class="info-row"><span class="text-muted">Feels Like</span><strong><?php echo round($weatherData['main']['feels_like']); ?>°C</strong></div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning m-4 text-center border-0 shadow-sm">
                <div class="fw-bold mb-1">🔍 Not found</div>
                <div class="small"><?php echo $displayErrorMessage; ?></div>
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>