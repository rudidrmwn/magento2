# Murada CategoryOptimizer - README

Module example untuk menampilkan produk dari kategori besar secara efisien.

## Endpoint
GET /categoryoptimizer/list?category_id={id}&page={n}&per_page={m}

## Praktik terbaik (ringkasan)
1. **Gunakan Elasticsearch** (Magento 2.4.x memerlukan/lebih baik menggunakan ES):
   - Pastikan atribut yang dipakai (category_ids, name, sku, price, visibility, status) diindex.
   - Tweak jumlah shards/replicas sesuai ukuran data; gunakan dedicated ES cluster jika >1M dokumen.
   - Gunakan doc_values dan mapping yang efisien.

2. **Indexing & Reindexing**
   - Gunakan mode reindex `Update on Save` + `cron`/bulk reindex untuk operasi massal.
   - Untuk impor massal, gunakan asynchronous bulk reindex (bypass reindex on save selama import).

3. **Pagination & Querying**
   - Hindari OFFSET besar di DB (OFFSET pagination mahal). Gunakan `search_after` (cursor-based) pada ES saat menavigasi deep pages.
   - Selalu batasi fields (`_source`) yang dikembalikan oleh search untuk mengurangi size.

4. **Denormalized / Precomputed Lists**
   - Untuk kategori yang sangat besar/critical, buat materialized lists (precomputed product id lists) yang diupdate via queue (RabbitMQ / cron).
   - Simpan list terurut (mis. priority) dan baca secara paged dari storage denormalized (Redis / DB table).

5. **Caching**
   - Cache hasil query per (category,page,per_page,filters) di Redis dengan TTL singkat (mis. 60s-300s) bila update sering.
   - Gunakan cache tags (mis. `catalog_category_{id}`) agar bisa flush saat perubahan produk/kategori.
   - Full Page Cache (Varnish) + edge caching + CDN untuk frontend.

6. **Avoid Loading Full Product Models**
   - Jangan load `\Magento\Catalog\Model\Product` untuk setiap item bila hanya butuh sku/name/price — ambil langsung dari index/flat table.
   - Jika perlu atribut tambahan, index itu ke Elasticsearch.

7. **Infrastructure**
   - Gunakan Redis untuk cache & session.
   - Varnish untuk FPC.
   - Optimize MySQL (innodb_buffer_pool, proper indexes).
   - Scale Elasticsearch horizontally.

8. **Monitoring & Pre-warming**
   - Monitor ES query latency and slow logs.
   - Pre-warm caches after deploy or bulk import.

## Implementasi contoh
- Controller `ListProducts` pada modul ini:
  - membuat SearchCriteria filter `category_ids = <id>`.
  - memanggil `ProductRepositoryInterface::getList(...)` (ini akan diterjemahkan ke ES).
  - meng-cache hasilnya ke Magento cache dengan tag `catalog_category_{id}`.

## Catatan produksi
- Untuk deep pagination, ganti ke search_after API (Elasticsearch) dan simpan last sort values sebagai cursor.
- Untuk sorting dinamis (mis. price, relevance), pertimbangkan per-sort materialized lists atau ES scroll/point-in-time queries.
