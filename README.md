# InstaxBundly

Website analisis **bundling produk Instax** berbasis **PHP Native** yang menerapkan **Algoritma Apriori** untuk menemukan pola pembelian pelanggan berdasarkan nilai **Support** dan **Confidence**, sehingga dapat menghasilkan rekomendasi bundling produk.

## Fitur

- Input data transaksi secara manual maupun import dataset.
- Analisis bundling produk menggunakan Algoritma Apriori berdasarkan nilai **Support**, **Confidence**, dan **Lift**.
- Setiap toko memiliki analisis bundling produknya masing-masing berdasarkan data transaksi yang dimiliki.
- Sistem hak akses pengguna (Admin, Staff, dan Viewer) dengan izin akses yang berbeda.

## Cara Menjalankan

Jalankan aplikasi menggunakan PHP Built-in Server:

```bash
php -S localhost:8000
```
