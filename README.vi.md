<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="Thư viện đại lý HiTechCloud cho PHP: Đặt mua, gia hạn và quản lý dịch vụ HiTechCloud ngay từ hệ thống tính cước của bạn"></p>

# Thư viện đại lý HiTechCloud cho PHP

[English](README.md) · **Tiếng Việt**

Thư viện PHP nằm dưới các module đại lý HiTechCloud cho Blesta, FOSSBilling, Paymenter và ClientExec. Đại lý bán lại dịch vụ của [my.hitechcloud.vn](https://my.hitechcloud.vn) dưới thương hiệu riêng thông qua User API công khai. Người viết module có thể dùng trực tiếp để nối thêm nền tảng tính cước khác. Cần PHP 8.1 trở lên, tài khoản đại lý và token API; phần HTTP do [`hitechcloud/sdk`](https://github.com/hitechcloudvn/hitechcloud-sdk) đảm nhiệm.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/hitechcloud-reseller-php-vi.pptx), [PDF](docs/presentation/hitechcloud-reseller-php-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Module nhận được gì: Vòng đời dịch vụ; Tên miền; Danh mục và giá; 10 nhóm dịch vụ; Thao tác của khách; OTE"></p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="Đặt mua → Cấp phát → Thanh toán → Báo kết quả"></p>

## Các lớp

[![CI](https://github.com/hitechcloudvn/hitechcloud-reseller-php/actions/workflows/ci.yml/badge.svg)](https://github.com/hitechcloudvn/hitechcloud-reseller-php/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/hitechcloud/reseller)](https://packagist.org/packages/hitechcloud/reseller)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

| Lớp | Việc |
|---|---|
| `Config` | Môi trường (`production` = `https://api.hitechcloud.vn/api`, `ote` = `https://ote.hitechcloud.vn/api`), token, cách thanh toán |
| `Api` | Một loại lỗi (`ApiException`), nhận ra thân `{"error": [...]}` trả kèm HTTP 200 |
| `Provisioning\Provisioner` | Vòng đời một dịch vụ: đặt mua, gia hạn, huỷ, chấm dứt, đổi gói/chu kỳ, tạm ngưng/mở lại theo nhóm |
| `Domain\Registrar` | Tra cứu, đăng ký, chuyển về, gia hạn tên miền, nameserver, mã EPP, khoá, ẩn thông tin, liên hệ, bản ghi DNS |
| `Catalog\Catalog`, `Catalog\Markup` | Đọc danh mục/sản phẩm của nhóm và tính giá bán (hệ số + cộng thêm + làm tròn) |
| `Actions\ServiceActions` | Thao tác ở trang khách theo nhóm, mỗi thao tác là một lời gọi User API thật |
| `Group\GroupRegistry` | 10 nhóm và danh mục sản phẩm của từng nhóm |

## Cài đặt

```bash
composer require hitechcloud/reseller
```

Gói này và `hitechcloud/sdk` đều có trên Packagist; gói zip phát hành của module nền tảng cũng đã kèm đủ thư viện.

## Cách dùng

```php
use HiTechCloud\Reseller\{Api, Config};
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;

$api = new Api(Config::fromArray(['environment' => 'ote', 'token' => getenv('HITECHCLOUD_TOKEN')]));
$p = new Provisioner($api, GroupRegistry::get('cloudserver'));
$order = $p->create(3028, 'm', 'vm1.example.com', ['3656' => ['21223' => 1]]);
echo $order->firstItemId(), ' paid: ', var_export($order->invoicePaid, true);
```

`3028` là mã sản phẩm, `m` là chu kỳ tháng, mảng cuối là các tuỳ chọn cấu hình của sản phẩm. Kết quả cho biết mã dịch vụ và hoá đơn đã được trả hay chưa.

## Thử trên OTE trước

OTE (`https://ote.hitechcloud.vn/api`) đăng nhập bằng chính tài khoản my.hitechcloud.vn; thao tác đọc trả dữ liệu thật, mọi thao tác ghi (đặt mua, thanh toán, gia hạn, huỷ, DNS…) được mô phỏng trong sandbox riêng, không đụng tài khoản thật. Một số endpoint (ví dụ bật/tắt VM) trả `501 ote_not_simulated` trên OTE; lõi báo nguyên lỗi đó.

## Nhóm dịch vụ

Cùng slug với module đại lý WHMCS / HostBill:

| Slug | Sản phẩm | Tạm ngưng |
|---|---|---|
| `cloudserver` | Cloud Server 2026, AMD EPYC, Cloud VDS, OpenClaw, Hermes Agent, VMware, Private Cloud, VPS trả theo mức dùng | Tạm ngưng / mở lại mọi máy ảo của dịch vụ (`POST /service/{id}/vms/{vm}/suspend` hoặc `/unsuspend`). |
| `gpu` | GPU Instance, NVIDIA B300/DGX B200/DGX H100/DGX Spark, GPU Clusters, AI Platform | Tạm ngưng / mở lại mọi máy ảo của dịch vụ (`POST /service/{id}/vms/{vm}/suspend` hoặc `/unsuspend`). |
| `dedicated` | Dedicated Server VN/VX1/Singapore, Bare Metal GPU, Colocation | Tắt / bật nguồn máy chủ (`POST /service/{id}/poweroff` hoặc `/poweron`). |
| `storage` | vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS, Cloud Backup | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `hostingemail` | V-Hosting, HiTechMail, vMail, Email Server, Google Workspace, Email Relay | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `ssl` | Chứng chỉ SSL Sectigo và các hãng khác | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `dns` | HiTechCloud Managed DNS và vùng DNS | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `licenses` | cPanel, DirectAdmin, Plesk, CloudLinux, Imunify360, JetBackup, LiteSpeed, Softaculous, Microsoft | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `services` | vKS/vMKS Kubernetes, cơ sở dữ liệu vDB, vWAF/vCWAF, vMonitor, vCDN, VPN, dải IP | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `domains` | Đăng ký, chuyển về và gia hạn tên miền (.vn và quốc tế) | Không áp dụng. |

Sản phẩm chỉ bán qua tư vấn (tư vấn, migration, giải pháp theo ngành…) không thuộc nhóm nào vì không có API đặt mua.

## Hàm tính cước và lời gọi API

Mỗi hàm billing ứng với một lời gọi User API thật, hoặc báo `UnsupportedOperationException`. Không có thao tác nào được báo thành công khi API không làm được.

| Hàm billing | User API |
|---|---|
| Tạo | `POST /order/{product_id}` (chu kỳ, tên miền, tuỳ chọn `custom`, `pay_method`), sau đó `POST /invoice/{id}/credit` nếu bật *trả bằng số dư* |
| Gia hạn | `POST /service/{id}/renew` + trả bằng số dư |
| Huỷ cuối kỳ | `POST /service/{id}/cancel` `immediate=false` |
| Chấm dứt | `POST /service/{id}/cancel` `immediate=true` |
| Đổi gói | `POST /service/{id}/upgrade` `{package, cycle, resources, send:true}` + trả bằng số dư |
| Đổi chu kỳ | `POST /service/{id}/cycle` |
| Tạm ngưng / mở lại | Theo nhóm (tạm ngưng VM, tắt/bật nguồn) hoặc `UnsupportedOperationException` |
| Rút yêu cầu huỷ | API không có → `UnsupportedOperationException` |
| Xoá tên miền | API không có → `UnsupportedOperationException` |

Khi số dư không đủ trả hoá đơn, kết quả ghi rõ (`invoicePaid = false` kèm ghi chú); module chuyển thành lỗi kích hoạt/gia hạn để đại lý nạp tiền rồi thử lại. Thử lại không bao giờ đặt đơn thứ hai.

## Phát triển

```bash
composer install
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
```

Kiểm thử dùng Guzzle mock, không gọi mạng.

## Giấy phép

MIT, xem [LICENSE](LICENSE).

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.vi.md)
