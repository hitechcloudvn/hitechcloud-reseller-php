<p align="center"><img src="images/banner-vi.png" alt="Thư viện đại lý HiTechCloud cho PHP"></p>

# Showcase: Thư viện đại lý HiTechCloud cho PHP

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Đặt mua, gia hạn và quản lý dịch vụ HiTechCloud ngay từ hệ thống tính cước của bạn.

Tải về: [PowerPoint](hitechcloud-reseller-php-vi.pptx) · [PDF](hitechcloud-reseller-php-vi.pdf)

## Một lõi cho nhiều nền tảng tính cước

| Trước đây | Với dự án này |
| --- | --- |
| Mỗi module viết lại đặt mua, gia hạn và huỷ | Provisioner lo trọn vòng đời dịch vụ |
| Hàm báo thành công dù API không làm được | Báo UnsupportedOperationException |
| Kích hoạt lỗi, thử lại thì đặt trùng đơn | Thử lại không bao giờ đặt đơn thứ hai |

## Module nhận được gì

<img src="images/features-vi.png" alt="Vòng đời dịch vụ; Tên miền; Danh mục và giá; 10 nhóm dịch vụ; Thao tác của khách; OTE">

## Từ đơn hàng đến dịch vụ hoạt động

<img src="images/flow-vi.png" alt="Đặt mua → Cấp phát → Thanh toán → Báo kết quả">

## Các lớp chính

| Thành phần | Nhiệm vụ |
| --- | --- |
| Config, Api | Môi trường, token, cách thanh toán và một loại lỗi |
| Provisioning\Provisioner | Vòng đời một dịch vụ |
| Domain\Registrar | Chức năng tên miền |
| Catalog\Catalog, Catalog\Markup | Sản phẩm của nhóm và giá bán |
| Actions\ServiceActions | Thao tác ở trang khách |
| Group\GroupRegistry | 10 nhóm và danh mục của từng nhóm |

## Thử trên OTE

1. Cài gói bằng Composer
2. Tạo token trên my.hitechcloud.vn
3. Đặt một đơn thử với môi trường ote

```bash
composer require hitechcloud/reseller
export HITECHCLOUD_TOKEN=hbuat_xxx
cat > order.php <<'PHP'
<?php require 'vendor/autoload.php';
use HiTechCloud\Reseller\{Api, Config};
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;
$api = new Api(Config::fromArray(['environment' => 'ote',
    'token' => getenv('HITECHCLOUD_TOKEN')]));
$p = new Provisioner($api, GroupRegistry::get('cloudserver'));
echo $p->create(3028, 'm', 'vm1.example.com')->firstItemId();
PHP
```

## Điều cần biết

- **Tạm ngưng tuỳ nhóm.** Sáu nhóm không có lệnh tạm ngưng trong API; hàm báo lỗi chứ không giả vờ thành công
- **Giữ đủ số dư.** Số dư không đủ trả hoá đơn thì kích hoạt báo lỗi cho tới khi bạn nạp thêm
- **OTE chưa mô phỏng hết.** Bật tắt máy trên OTE trả 501 ote_not_simulated

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-reseller-php-vi.pdf)
