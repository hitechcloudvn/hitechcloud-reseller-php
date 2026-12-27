# Lõi đại lý HiTechCloud cho PHP

[English](README.md)

Lõi cấp phát dịch vụ trung lập nền tảng, dùng chung cho các module đại lý HiTechCloud trên **Blesta, FOSSBilling, Paymenter, ClientExec và Upmind**. Đại lý bán lại dịch vụ của [my.hitechcloud.vn](https://my.hitechcloud.vn) dưới thương hiệu riêng thông qua **User API** công khai.

Toàn bộ phần HTTP (xác thực, làm mới token, thử lại, giới hạn tần suất) do SDK chính thức [`hitechcloud/sdk`](https://github.com/hitechcloudvn/hitechcloud-sdk) (v2.0.0) đảm nhiệm. Gói này chỉ thêm những gì nền tảng billing cần:

| Lớp | Việc |
|---|---|
| `Config` | Môi trường (`production` = `https://api.hitechcloud.vn/api`, `ote` = `https://ote.hitechcloud.vn/api`), token, cách thanh toán |
| `Api` | Một loại lỗi (`ApiException`), nhận ra thân `{"error": [...]}` trả kèm HTTP 200 |
| `Provisioning\Provisioner` | Vòng đời một dịch vụ: đặt mua, gia hạn, huỷ, chấm dứt, đổi gói/chu kỳ, tạm ngưng/mở lại theo nhóm |
| `Domain\Registrar` | Tra cứu, đăng ký, chuyển về, gia hạn tên miền, nameserver, mã EPP, khoá, ẩn thông tin, liên hệ, bản ghi DNS |
| `Catalog\Catalog`, `Catalog\Markup` | Đọc danh mục/sản phẩm của nhóm và tính giá bán (hệ số + cộng thêm + làm tròn) |
| `Actions\ServiceActions` | Thao tác ở trang khách theo nhóm, mỗi thao tác là một lời gọi User API thật |
| `Group\GroupRegistry` | 10 nhóm và danh mục sản phẩm của từng nhóm |

## Nhóm dịch vụ

Cùng slug với module đại lý WHMCS / HostBill:

| Slug | Sản phẩm | Tạm ngưng |
|---|---|---|
| `cloudserver` | Cloud Server 2026, AMD EPYC, Cloud VDS, OpenClaw, Hermes Agent, VMware, Private Cloud, pay-as-you-go VPS | Tạm ngưng / mở lại mọi máy ảo của dịch vụ (`POST /service/{id}/vms/{vm}/suspend|unsuspend`). |
| `gpu` | GPU Instance, NVIDIA B300/DGX B200/DGX H100/DGX Spark, GPU Clusters, AI Platform | Tạm ngưng / mở lại mọi máy ảo của dịch vụ (`POST /service/{id}/vms/{vm}/suspend|unsuspend`). |
| `dedicated` | Dedicated Server VN/VX1/Singapore, Bare Metal GPU, Colocation | Tắt / bật nguồn máy chủ (`POST /service/{id}/poweroff|poweron`). |
| `storage` | vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS, Cloud Backup | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `hostingemail` | V-Hosting, HiTechMail, vMail, Email Server, Google Workspace, Email Relay | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `ssl` | Sectigo and other SSL certificates | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `dns` | HiTechCloud Managed DNS and DNS zones | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `licenses` | cPanel, DirectAdmin, Plesk, CloudLinux, Imunify360, JetBackup, LiteSpeed, Softaculous, Microsoft | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `services` | vKS/vMKS Kubernetes, vDB managed databases, vWAF/vCWAF, vMonitor, vCDN, VPN, IP ranges | User API không hỗ trợ: module **báo lỗi**, trừ khi sản phẩm đặt chế độ tạm ngưng "chỉ cục bộ" (dịch vụ gốc vẫn chạy và vẫn tính tiền). |
| `domains` | Domain registration, transfer and renewal (.vn and international TLDs) | Không áp dụng. |

Sản phẩm chỉ bán qua tư vấn (tư vấn, migration, giải pháp theo ngành…) không thuộc nhóm nào vì không có API đặt mua.

## Ánh xạ trung thực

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

## Cài đặt

```bash
composer require hitechcloud/reseller
```

SDK chưa có trên Packagist: thêm dạng path hoặc VCS repository (xem `composer.json`), hoặc dùng gói zip phát hành của module nền tảng (đã kèm đủ thư viện).

## Thử trên OTE trước

OTE (`https://ote.hitechcloud.vn/api`) đăng nhập bằng chính tài khoản my.hitechcloud.vn; thao tác đọc trả dữ liệu thật, mọi thao tác ghi (đặt mua, thanh toán, gia hạn, huỷ, DNS…) được mô phỏng trong sandbox riêng, không đụng tài khoản thật. Một số endpoint (ví dụ bật/tắt VM) trả `501 ote_not_simulated` trên OTE; lõi báo nguyên lỗi đó.

## Phát triển

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer install
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
```

Kiểm thử dùng Guzzle mock, không gọi mạng.

## Giấy phép

MIT
