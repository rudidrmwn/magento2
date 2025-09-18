# MAGENTO 2.4.8 📸


## ✨ Features

- **PunchOutDemo** - Drag and drop multiple image upload
- **Category Optimizer** - Responsive grid layout for optimal viewing
- **PunchOut Session** - Like, comment, and share photos
- **Cms Category Products** - Personalized profiles with photo collections

## 🚀 Tech Stack

- **Frontend**: React.js, Tailwind CSS
- **Backend**: Node.js, Express.js
- **Database**: MariaDB
  
## 📦 Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/rudidrmwn/photoshare.git
   cd photoshare
   ```
2. ** Composer Install **
   ```bash
   composer install      
   ```

3. ** Magento Install Sample Data **
   ```bash
    bin/magento setup:install \
    --base-url=http://yourdomain.com \
    --db-host=localhost \
    --db-name=yourdatabasename \
    --db-user=yourusername \
    --db-password= yourpassword \
    --admin-firstname=Admin \
    --admin-lastname=Admin \
    --admin-email=admin@admin.com \
    --admin-user=admin \
    --admin-password=admin123 \
    --language=en_US \
    --currency=USD \
    --timezone=Asia/Jakarta \
    --use-rewrites=1
   ```

4. ** Enable Module **
   ```bash
    php bin/magento setup:upgrade
    php bin/magento setup:di:compile
    php bin/magento cache:flush
   ```

5. ** Akses Url Punchout Demo **
   ```bash
   http://your-magento.local/punchout/test
   
   Hasil Berupa json
   {
    "success": true,
    "message": "Hello from Punchout Demo!",
    "module": "Murada_PunchoutDemo"
    }

   ```
6. ** Request Payload PunchOut Session **
   ```bash
    curl -X POST http://your-magento.local/punchout/session \
    -H "Content-Type: application/xml" \
    -d '<cXML>
            <Request>
            <PunchOutSetupRequest>
                <BuyerCookie>ABC123XYZ</BuyerCookie>
            </PunchOutSetupRequest>
            </Request>
        </cXML>'

    Response JSON:
    {
        "success": true,
        "message": "PunchOut session created",
        "buyer_cookie": "ABC123XYZ",
        "session_token": "e3f4d2...longhash...",
        "expires_in": 3600
    }

   ```
7. ** Display Block Products **
   ```bash
   {{block class="Murada\CmsCategoryProducts\Block\CategoryProducts" category_id="12" template="Murada_CmsCategoryProducts::grid.phtml"}}
   
   ```
8 . ** Enable Module **
   ```bash
    php bin/magento module:enable Murada_CmsCategoryProducts
    php bin/magento setup:upgrade
    php bin/magento setup:di:compile
    php bin/magento cache:flush
    ```

