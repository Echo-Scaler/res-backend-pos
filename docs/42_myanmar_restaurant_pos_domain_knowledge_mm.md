# မြန်မာနိုင်ငံ စားသောက်ဆိုင် POS စနစ်ဆိုင်ရာ Domain Knowledge နှင့် လက်တွေ့လုပ်ငန်းခွင် စံနှုန်းများ (Myanmar Restaurant POS Domain Knowledge)

> [!IMPORTANT]
> ဤစာတမ်းသည် မြန်မာနိုင်ငံရှိ စားသောက်ဆိုင်များ၊ လက်ဖက်ရည်ဆိုင်များ၊ ဘီယာ/အကင်ဆိုင်များနှင့် ဟော့ပေါ့ဆိုင်များ၏ လက်တွေ့လုပ်ငန်းခွင် (Real-World Floor Operations) နှင့် ကိုက်ညီသော POS Domain Knowledge များကို စုစည်းထားခြင်း ဖြစ်ပါသည်။

---

## ၁။ မြန်မာနိုင်ငံ စားသောက်ဆိုင် အမျိုးအစားများနှင့် POS လိုအပ်ချက် (Myanmar Dining Archetypes)

| ဆိုင်အမျိုးအစား | လက်တွေ့ လုပ်ငန်းသဘာဝ | POS တွင် မဖြစ်မနေ ပါဝင်ရမည့် စနစ်များ |
| :--- | :--- | :--- |
| **လက်ဖက်ရည်ဆိုင်နှင့် မုန့်ဆိုင် (Tea Shops & Cafes)** | အော်ဒါအကြိမ်ရေများပြီး စားပွဲခုံ မျှဝေထိုင်လေ့ရှိသည်။ | Rapid Modifiers (*ပေါ့ဆိမ့်/ကျဆိမ့်/အစပ်လျှော့*)၊ **Split-Bill (ခွဲရှင်းစနစ်)**။ |
| **ဘီယာဆိုင်၊ BBQ နှင့် ဟော့ပေါ့ (Beer/BBQ/Hotpot)** | ထပ်ခါတလဲလဲ မှာယူခြင်း (Repeat Rounds) နှင့် အရက်/ဘီယာ ပါဝင်သည်။ | **Repeat Round Append**, **18+ Staff PIN Verification**, `viss` (`ပိဿာ`) Unit Inventory။ |
| **ခေတ်မီ ထိုင်စား + ပါဆယ်ဆိုင် (Casual & Kiosk)** | ဝန်ထမ်းအင်အား ချွေတာလိုပြီး မြန်ဆန်သော ငွေရှင်းစနစ် လိုအပ်သည်။ | **Table QR (Post-Pay)** + **Self-Checkout Kiosk (Pre-Pay Token)** + **Auto-KDS**။ |

---

## ၂။ ငွေကြေး (MMK) နှင့် ဒစ်ဂျစ်တယ် ငွေပေးချေမှု စနစ် (Currency & MMQR)

1. **Integer MMK Only (`0` Decimals):**
   - မြန်မာကျပ်ငွေတွင် ဒသမကိန်း (`.00`) မသုံးဘဲ Whole-number `BIGINT` (`MMK`) ဖြင့်သာ တွက်ချက်ရပါမည်။
2. **50 / 100 MMK Cash Rounding:**
   - ၁ ကျပ်၊ ၅ ကျပ်၊ ၁၀ ကျပ်၊ ၂၀ ကျပ်တန် အကြွေစေ့/ငွေစက္ကူများ ရှားပါးသဖြင့် ငွေသား (`CASH`) ရှင်းချိန်တွင်သာ အနီးစပ်ဆုံး `50` သို့မဟုတ် `100` ကျပ်သို့ Rounding ပြုလုပ်ပြီး၊ ဒစ်ဂျစ်တယ် ငွေပေးချေမှုများတွင် တိကျသော ကျပ်ဂဏန်းအတိုင်း ကောက်ခံရပါမည် (`round_cash_only = true`)။
3. **MMQR & Mobile Wallets:**
   - **KBZPay, WavePay, AYA Pay, CB Pay, MMQR** နှင့် **Card** များကို လက်ခံနိုင်ပြီး၊ အင်တာနက်/Wallet API နှေးကွေးချိန်တွင် ဧည့်သည်များ ပိတ်မိမနေစေရန် Self-Checkout Kiosk ၌ **Cash Fallback (`CASH_COUNTER`)** ပါရှိရပါမည်။

---

## ၃။ လျှပ်စစ်မီး၊ အင်တာနက်နှင့် မြန်မာစာ ပရင်တာ (Resilience & Thermal Printing)

- **Local LAN First:** မီးပျက်ခြင်းနှင့် Fiber/4G လိုင်းကျခြင်းများအတွက် ဆိုင်တွင်း Local Wi-Fi / LAN ဖြင့် 80mm Network Thermal Printer (`TCP 9100`) များ ချိတ်ဆက်အသုံးပြုခြင်းသည် အသင့်တော်ဆုံး ဖြစ်ပါသည်။
- **Burmese Unicode Thermal Slips:** စျေးသက်သာသော Thermal Printer အချို့တွင် Raw Text ESC/POS Mode ဖြင့် မြန်မာစာ ပါဌ်ဆင့်များ ပျက်တတ်သဖြင့် 80mm HTML/Raster Print View (`line-height >= 1.6`) ဖြင့် ထုတ်ပေးခြင်းက အမှားအယွင်း ကင်းဝေးစေပါသည်။

---

## ၄။ IRD ကုန်သွယ်လုပ်ငန်းခွန် (5% Commercial Tax) နှင့် ဝန်ထမ်းထိန်းချုပ်မှု

- **Inclusive vs Exclusive Tax:** Tea Shop / Cafe များတွင် `Inclusive (5%)` ကို အသုံးများပြီး Casual/Fine Dining ဆိုင်များတွင် `Exclusive (5%)` + `Service Charge (10% Dine-In Only)` ကို အသုံးများပါသည်။
- **Bilingual UI (`မြန်မာ` / `EN`) & Staff PIN:** ဝန်ထမ်းအသစ်များ မြန်မြန်ဆန်ဆန် သုံးတတ်စေရန် နှစ်ဘာသာ UI ထားရှိပြီး၊ ဟင်းပွဲဖျက်သိမ်းမှု (Void) နှင့် `18+` စစ်ဆေးမှုများကို **Staff PIN Override + Audit Log** ဖြင့် တင်းကျပ်စွာ ထိန်းချုပ်ရပါမည်။
