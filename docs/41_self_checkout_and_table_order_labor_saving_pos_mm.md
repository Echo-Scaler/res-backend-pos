# စားသောက်ဆိုင် Self-Checkout နှင့် Table-Order (Labor-Saving) POS စနစ် ဗိသုကာ၊ ပြင်ဆင်/ဖယ်ရှား/အဆင့်မြှင့်တင်မှု မှတ်တမ်းနှင့် အဆင့်ဆင့် လမ်းညွှန်

> [!IMPORTANT]
> ### 🎯 စနစ်၏ အဓိက ရည်မှန်းချက် (Labor-Saving Hybrid POS Architecture)
> ဤစာတမ်းသည် လက်ရှိ [`res-backend-pos`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos) Laravel POS စနစ်အား **ဝန်ထမ်းအင်အား ချွေတာနိုင်သော (Labor-Saving) Self-Checkout Kiosk နှင့် Table QR Order POS စနစ်** အဖြစ်သို့ ပြောင်းလဲတည်ဆောက်ရန်အတွက်:
> 1. **ဘာတွေ ပြုပြင်ရမလဲ (Repair)**
> 2. **ဘာတွေ ဖယ်ရှားရမလဲ (Remove)**
> 3. **ဘာတွေ အသစ်ထည့်/အဆင့်မြှင့်ရမလဲ (Update / Add)**
> 4. **အဆင့်ဆင့် တည်ဆောက်ရမည့် လမ်းပြမြေပုံ (Step-by-Step Guide)**
> တို့ကို မြန်မာဘာသာဖြင့် အသေးစိတ် ပြုစုထားခြင်း ဖြစ်ပါသည်။

---

## ၁။ စနစ်လုပ်ငန်းစဉ် ဗိသုကာ (Hybrid Labor-Saving POS Architecture)

အတည်ပြုထားသော လုပ်ငန်းလည်ပတ်မှု ပုံစံမှာ အောက်ပါအတိုင်း ဖြစ်ပါသည်:
- **Dine-In (Post-Pay):** ဧည့်သည်သည် စားပွဲရှိ QR Code ကို Scan ဖတ်၍ မှာယူသည် (ထပ်မံမှာယူသည့် Repeat Rounds များသည် လက်ရှိ Table Order ထဲသို့ အလိုအလျောက် ပေါင်းထည့်သွားသည်)။ စားသောက်ပြီးနောက် Self-Checkout Kiosk တွင် Bill Slip Barcode ကို Scan ဖတ်၍ KBZPay/WavePay/Card ဖြင့် ကိုယ်တိုင် ငွေရှင်းနိုင်သည် (ငွေသားဖြင့် ရှင်းလိုပါက Cash Fallback ဖြင့် Cashier Counter သို့ လွှဲပေးသည်)။
- **Takeaway (Pre-Pay):** ဧည့်သည်သည် Self-Checkout Kiosk တွင် ကိုယ်တိုင် မှာယူပြီး ကြိုတင်ငွေရှင်းကာ **Pickup Token နံပါတ်** ရယူသည်။
- **Auto-Dispatch Kitchen:** Staff မှ Manual Verify နှိပ်စရာမလိုဘဲ QR နှင့် Kiosk အော်ဒါများသည် **KDS Screen နှင့် 80mm Thermal Printer** သို့ ချက်ချင်း အလိုအလျောက် ရောက်ရှိသည်။
- **Myanmar MMK Standard:** ငွေကြေးအားလုံးကို Integer `MMK` ဖြင့်သာ တွက်ချက်ပြီး `TaxCalculationService` မှ 5% Commercial Tax, Service Charge နှင့် 50/100 MMK Cash Rounding တို့ကို တစ်နေရာတည်းမှ ထိန်းချုပ်သည်။

```mermaid
flowchart TD
    subgraph DineIn["🍽️ Dine-In (Post-Pay Table-Order)"]
        QR["📱 ဧည့်သည် Table QR Scan ဖတ်သည်<br>(GET /order/table/{qr_token})"] --> AppOrNew{"စားပွဲတွင် မရှင်းရသေးသော<br>Active Order ရှိသလား?"}
        AppOrNew -- ရှိသည် --> Append["လက်ရှိ Order ထဲသို့ Repeat Round<br>အဖြစ် ဟင်းပွဲအသစ် ပေါင်းထည့်သည်"]
        AppOrNew -- မရှိပါ --> NewOrder["Order အသစ် ဖွင့်သည်<br>(status: OCCUPIED)"]
    end

    subgraph Takeaway["🛍️ Takeaway (Pre-Pay Kiosk)"]
        KioskMenu["🖥️ Self-Checkout Kiosk<br>(GET /kiosk)"] --> KioskOrder["Pre-Pay Order ဖွင့်သည်<br>(Pickup Token #T-001)"]
    end

    Append --> AutoKDS["⚡ Auto-Dispatch to KDS &<br>80mm Thermal Printer"]
    NewOrder --> AutoKDS
    KioskOrder --> KioskPay{"💳 ငွေပေးချေမှု စနစ်<br>(Idempotent Key)"}

    QRPay["🧾 ဧည့်သည် Bill Slip ကို<br>Kiosk တွင် Scan ဖတ်သည်"] --> KioskPay
    KioskPay -- "KBZPay / WavePay / Card" --> Gateway["Dynamic QR / Card<br>Status Polling -> PAID"]
    KioskPay -- "Pay Cash (Fallback)" --> Cashier["💵 Cashier Register သို့ လွှဲသည်<br>(CashierCheckoutController)"]

    Gateway --> Release["✅ Order COMPLETED<br>Table -> DIRTY / VACANT<br>QR Token Rotate + Stock Ledger နှုတ်"]
    Cashier --> Release
```

---

## ၂။ ပြုပြင်ရမည့် အစိတ်အပိုင်းများ (What Must Be REPAIRED)

လက်ရှိ Codebase ကို စစ်ဆေးရာတွင် လုပ်ငန်းခွင်၌ အမှားအယွင်းနှင့် ငွေကြေး/စာရင်း ကွာဟမှု ဖြစ်စေနိုင်သော အောက်ပါ ပြဿနာ (၆) ခုကို မဖြစ်မနေ ပြုပြင်ရန် လိုအပ်ပါသည်:

| စဉ် | ပြဿနာ (Issue / Bug) | လက်ရှိ ဖိုင်နေရာ (File Path) | ပြုပြင်ရမည့် နည်းလမ်း (Required Repair) |
| :--- | :--- | :--- | :--- |
| **၁** | **QR ထပ်မှာတိုင်း Order အသစ်ဖြစ်ပြီး အဟောင်းပျောက်ခြင်း** | [`CustomerOrderController.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Http/Controllers/Web/CustomerOrderController.php#L87-L109) | Table တွင် မရှင်းရသေးသော `current_order_id` ရှိနေပါက Order အသစ်မဖွင့်ဘဲ လက်ရှိ Order ထဲသို့ `OrderItem` များ ပေါင်းထည့်ပြီး Subtotal/Tax ပြန်တွက်ရန်။ |
| **၂** | **QR Token အသေဖြစ်နေခြင်းနှင့် Idempotency Key မရှိခြင်း** | [`DiningTable.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Models/DiningTable.php), [`Order.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Models/Order.php) | ငွေရှင်းပြီးတိုင်း `$table->regenerateQrToken()` ဖြင့် QR Token အသစ်လဲပေးရန် (ဆိုင်ပြင်ပမှ Troll Order တင်မှု ကာကွယ်ရန်)။ Order နှင့် Payment တိုင်းတွင် `idempotency_key` (UUIDv4) ထည့်၍ Double-click / Network retry ကြောင့် နှစ်ခါမကျစေရန်။ |
| **၃** | **Tax 5% ကို Hardcode ရေးထားခြင်း** | `CustomerOrderController.php`, `StaffFloorController.php`, `CashierCheckoutController.php` | `round($subtotal * 0.05)` ဟု Hardcode ရေးထားမှုများကို ဖျက်ပြီး [`TaxCalculationService.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Services/TaxCalculationService.php) မှတစ်ဆင့် Inclusive/Exclusive, Service Charge, Packaging Fee နှင့် MMK Rounding များကို တစ်ပြေးညီ တွက်ချက်ရန်။ |
| **၄** | **Product ဈေးနှုန်းတွင် `decimal:2` သုံးထားခြင်း** | [`Product.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Models/Product.php#L28-L29) | `price` နှင့် `cost_price` cast များကို `decimal:2` မှ `integer` (Whole-number MMK) သို့ ပြောင်းလဲရန်။ |
| **၅** | **Stock နှုတ်ယူမှုနှင့် Immutable Ledger မရှိခြင်း** | [`InventoryController.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Http/Controllers/Web/InventoryController.php), [`ProductRecipe.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Models/ProductRecipe.php) | `inventory_ledger` ဇယားအသစ်တည်ဆောက်ပြီး Order/Checkout ပြီးတိုင်း `SELECT ... FOR UPDATE` ဖြင့် Lock ချကာ `ProductRecipe` အတိုင်း Stock နှုတ်ယူမှတ်တမ်းတင်ရန်။ |
| **၆** | **ငွေရှင်းပြီး Table Status တန်း `VACANT` ဖြစ်ခြင်း** | [`CashierCheckoutController.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Http/Controllers/Web/CashierCheckoutController.php#L221-L224) | ငွေရှင်းပြီးပါက Table ကို `DIRTY` (သန့်ရှင်းရေးလုပ်ရန်) အခြေအနေသို့ ပြောင်းပြီး ဝန်ထမ်း/စနစ်မှ Clean လုပ်ပြီးမှ `VACANT` ပြန်ဖွင့်နိုင်အောင် ပြင်ဆင်ရန်။ |

---

## ၃။ ဖယ်ရှားရမည့် အစိတ်အပိုင်းများ (What Must Be REMOVED)

ဝန်ထမ်းအင်အား ချွေတာနိုင်ရန် (Labor-Saving) နှင့် Codebase သန့်ရှင်းစေရန် အောက်ပါတို့ကို ဖယ်ရှားရပါမည်:

1. **Promotions & Coupons အကြွင်းအကျန် Dead Code များ ဖယ်ရှားခြင်း** (Docs 38 တွင် Route/View ဖယ်ရှားပြီးဖြစ်သော်လည်း ကျန်နေသေးသော ဖိုင်များ):
   - [`app/Models/Promotion.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Models/Promotion.php) ကို ဖျက်ရန်။
   - [`app/Http/Resources/PromotionResource.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Http/Resources/PromotionResource.php) ကို ဖျက်ရန်။
   - [`database/seeders/RoleSeeder.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/database/seeders/RoleSeeder.php#L22) မှ `'manage-promotions'` permission ကို ဖယ်ရှားရန်။
   - [`app/Http/Controllers/Web/AdminModuleController.php`](file:///c:/Users/KyawWaiYan/Desktop/res-backend-pos/app/Http/Controllers/Web/AdminModuleController.php#L140-L151) မှ `'promotions'` configuration block ကို ဖယ်ရှားရန်။
2. **Placeholder View များကို အစားထိုး/ဖယ်ရှားခြင်း**:
   - `AdminModuleController` ရှိ `'payments'` placeholder ကို အစားထိုး၍ Self-Checkout Kiosk & Payment Gateway Management စာမျက်နှာ တည်ဆောက်ရန်။
3. **Manual Order Verification Bottleneck ကို ဖယ်ရှားခြင်း**:
   - QR Order ဝင်တိုင်း Waiter/Staff က Manual "Verify" နှိပ်မှ မီးဖိုချောင်သို့ ရောက်သည့် ကြားခံအဆင့်ကို ဖယ်ရှားပြီး **Auto-Dispatch to KDS & 80mm Printer** စနစ်ဖြင့် အစားထိုးရန်။

---

## ၄။ အသစ်ထည့်သွင်း / အဆင့်မြှင့်တင်ရမည့် အစိတ်အပိုင်းများ (What Must Be UPDATED / ADDED)

1. **Self-Checkout Kiosk Portal (`/kiosk`)**:
   - **Takeaway Pre-Pay Mode:** Touchscreen-friendly Dark Obsidian UI ဖြင့် ဟင်းပွဲရွေးချယ်ခြင်း၊ ငွေရှင်းခြင်းနှင့် **Pickup Token (ဥပမာ `T-001`)** ထုတ်ပေးခြင်း။
   - **Dine-In Post-Pay Mode:** ဧည့်သည်၏ Bill Slip Barcode/Order Number ကို Scan ဖတ်၍ စုစုပေါင်းကျသင့်ငွေကို ပြသကာ ငွေရှင်းပေးခြင်း။
   - **45s Idle Timeout & Privacy Wipe:** စက်ရှေ့တွင် လူမရှိတော့ပါက ၄၅ စက္ကန့်အကြာတွင် Cart နှင့် Session ကို အလိုအလျောက် ရှင်းလင်းပေးခြင်း (Payment `AUTHORIZING` ဖြစ်နေချိန်တွင် မရှင်းလင်းပါ)။
   - **Age-Restricted Item Hold:** အရက်/ဘီယာ (`is_alcohol = true` / `is_age_restricted = true`) ပါဝင်ပါက Manager/Staff PIN ဖြင့် အတည်ပြုခိုင်းခြင်း။
2. **Digital-First Payment Gateway + Cash Fallback**:
   - KBZPay / WavePay Dynamic QR (MPM) နှင့် Card Payment များကို Idempotent Polling ဖြင့် စစ်ဆေးအတည်ပြုခြင်း။
   - ငွေသားဖြင့် ရှင်းလိုသော ဧည့်သည်များအတွက် **"Pay Cash at Counter"** ခလုတ်နှိပ်ပါက Order ကို `PENDING_CASH` အခြေအနေဖြင့် Cashier Register (`CashierCheckoutController`) သို့ တန်းစီပို့ပေးခြင်း။
3. **Real-Time Kitchen Display System (KDS) (`/kds`) & Auto-Print**:
   - Station အလိုက် (`HOT_KITCHEN`, `DRINK_BAR`, `EXPO`) ခွဲခြားပြသသော KDS မျက်နှာပြင်။
   - တစ်ချက်နှိပ်ရုံဖြင့် **"Bump / Ready"** လုပ်နိုင်ပြီး Takeaway Pickup Screen သို့မဟုတ် Waiter ထံ အချက်ပြပေးခြင်း။

---

## ၅။ အဆင့်ဆင့် တည်ဆောက်ရမည့် လမ်းပြမြေပုံ (Step-by-Step Implementation Guide)

### အဆင့် (၁) - Database Migrations နှင့် Core Models ပြင်ဆင်ခြင်း
1. `orders`, `payments`, `products` ဇယားများတွင် `idempotency_key`, `channel`, `pickup_token`, `kiosk_terminal_id`, `kds_station`, `is_age_restricted`, `track_inventory` ကော်လံများ ထည့်သွင်းခြင်း။
2. `inventory_ledger` နှင့် `kds_tickets` ဇယားအသစ်များ တည်ဆောက်ခြင်း။
3. `Product`, `Order`, `Payment`, `DiningTable` Model များကို Update လုပ်ခြင်း (`Product` cast ကို `integer` MMK ပြောင်းခြင်း)။

### အဆင့် (၂) - Dead Code များ ဖယ်ရှားခြင်း
1. `Promotion.php` နှင့် `PromotionResource.php` ဖိုင်များကို ဖျက်ခြင်း။
2. `RoleSeeder.php` တွင် `manage-promotions` ကို ဖယ်ရှားပြီး `manage-kiosk`, `operate-kds` permission များ ထည့်သွင်းခြင်း။
3. `AdminModuleController.php` မှ `promotions` config ကို ဖယ်ရှားခြင်း။

### အဆင့် (၃) - Domain Services တည်ဆောက်ခြင်း (`OrderPricingService` & `InventoryLedgerService`)
1. `OrderPricingService` ကို တည်ဆောက်၍ `TaxCalculationService` မှတစ်ဆင့် Dine-in / Takeaway / QR / Kiosk ဈေးနှုန်းနှင့် အခွန်အားလုံးကို တစ်နေရာတည်းမှ တွက်ချက်စေခြင်း။
2. `InventoryLedgerService` ကို တည်ဆောက်၍ `DB::transaction` + `lockForUpdate()` ဖြင့် `inventory_ledger` ထဲသို့ Stock အဝင်/အထွက် မှတ်တမ်းတင်ခြင်း။

### အဆင့် (၄) - Controllers, Routes နှင့် Blade UI များ တည်ဆောက်ခြင်း
1. `CustomerOrderController` တွင် Repeat Round Append Logic, Idempotency Key နှင့် Auto-KDS Dispatch ထည့်သွင်းခြင်း။
2. `CashierCheckoutController` တွင် `OrderPricingService` ချိတ်ဆက်ခြင်း၊ ငွေရှင်းပြီး `qr_token` Rotate လုပ်ခြင်းနှင့် Table Status `DIRTY` ပြောင်းလဲခြင်း။
3. `SelfCheckoutKioskController` + `resources/views/kiosk/index.blade.php` (Takeaway Pre-Pay + Dine-In Bill Scan + Digital/Cash Fallback + 45s Idle Wipe) တည်ဆောက်ခြင်း။
4. `KdsController` + `resources/views/kds/index.blade.php` (Station Routing + Bump Ready) တည်ဆောက်ခြင်း။

### အဆင့် (၅) - Automated Tests & Code Quality စစ်ဆေးခြင်း
1. Feature Tests အသစ်များ ရေးသားခြင်း:
   - `TableQrRepeatRoundTest` (QR ထပ်မှာခြင်း၊ Idempotency၊ Token Rotation)
   - `SelfCheckoutKioskTest` (Takeaway Pre-Pay Token, Dine-In Bill Scan, Cash Fallback, Tax/Rounding)
   - `KdsAutoDispatchTest` (Auto-dispatch KDS tickets, Bump Ready)
2. အောက်ပါ Command များဖြင့် ၁၀၀% Pass ဖြစ်ကြောင်း စစ်ဆေးအတည်ပြုခြင်း:
   ```powershell
   .\vendor\bin\pint --test
   php artisan test
   ```
