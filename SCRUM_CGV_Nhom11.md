# Kế hoạch Scrum cho website bán vé xem phim của Nhóm 11

**Mục tiêu sản phẩm.** Khách truy cập bằng điện thoại hoặc máy tính có thể tìm một suất còn bán, biết chính xác số tiền, giữ ghế, thanh toán và nhận vé dùng được tại cửa rạp. Nhân viên quầy và khách online dùng chung dữ liệu ghế. Khi tiền và trạng thái đơn chưa khớp, nhân viên tra được giao dịch để xử lý.

**Phạm vi đề xuất.** Bốn thành viên, bốn sprint, mỗi sprint hai tuần. Mốc đầu tiên là phiên bản có thể chạy thử trên staging với một cổng thanh toán sandbox. Việc mở bán bằng tiền thật là quyết định phát hành riêng sau thử nghiệm và sau khi đơn vị vận hành có tài khoản thương nhân. Nhóm tự điều chỉnh khối lượng sau Sprint 1 theo quỹ giờ thực tế.

## 1. Website hiện đang ở đâu?

Rà bản Laravel tại commit `2522b38` ngày 12/12/2026. Trang khám phá, chi tiết phim PH01, chọn ghế SC-101, thanh toán và Vé của tôi đều trả về HTML với mã 200 khi gọi qua Laravel. Trình duyệt dùng để rà soát bị timeout khi kết nối localhost. Các nhận xét về bố cục dựa trên mẫu Blade; kiểm tra thao tác cảm ứng, khoảng cách và độ tràn màn hình là việc nghiệm thu trên thiết bị.

| Tình huống của khách | Quan sát trong dự án | Hệ quả và mã backlog |
|---|---|---|
| Tối nay muốn xem phim ở rạp gần nhà | SQLite có 9 suất, cùng ngày 30/11/2026. Trang chi tiết ghi cố định ngày này là “Hôm nay”. Bộ lọc gửi rạp và ngày nhưng danh sách suất chỉ lọc theo phim, định dạng. | Khách có thể chọn rạp hoặc đổi ngày mà vẫn thấy suất cũ. BV01–02 |
| Xem phim và bấm mua trên điện thoại | Đã có poster, nút trailer, sơ đồ ghế và tóm tắt đơn. Nút trailer hiện thông báo. Trang khách có điều khiển đổi ngữ cảnh và trang thanh toán có nút mô phỏng lỗi. | Ưu tiên nút Mua vé, trailer mở được và màn hình khách tách khỏi thao tác demo. BV03–04 |
| Hai người cùng chọn ghế D4 | Lượt chọn được lưu ở session. Khi hoàn tất đơn, BookingService mới kiểm tra và khóa vé trong giao dịch. Web và POS đều gọi cùng dịch vụ. | Tận dụng dịch vụ hiện có để giữ chỗ trước thanh toán cho cả hai kênh. BV05–06 |
| Kiểm tra giá trước khi trả | Hàm tính giá truyền cố định “Cuối tuần” và “Sau 17:00”. Khi hoàn tất đơn, ứng dụng tự ghi giao dịch thành công. | Tính từ suất thực, lưu giá đã chốt và nhận kết quả từ cổng thử nghiệm. BV07–10 |
| Hai người mua cùng đơn nhưng đến rạp lệch giờ | Vé có trường mã QR, nhưng Vé của tôi hiển thị mã cấp đơn. Luồng cho vào phòng tìm đơn và cập nhật các vé theo mã đơn. | Hiển thị và quét riêng từng ghế, hỗ trợ đơn nhiều vé. BV11–12 |

Các tệp cần mở trước khi sửa nằm trong `cgv-web/`: `routes/web.php`, `app/Http/Controllers/CustomerController.php`, `app/Services/BookingService.php`, `app/Services/OperationsService.php`, `resources/views/customer/movie-detail.blade.php`, `resources/views/customer/payment.blade.php`, `resources/views/customer/tickets.blade.php` và `tests/Feature/CgvRoutesAndRulesTest.php`.

## 2. Nhóm Scrum và trách nhiệm đề xuất

| Thành viên | Trách nhiệm Scrum | Đóng góp trực tiếp |
|---|---|---|
| Nguyễn Cao Sang | Product Owner, đồng thời tham gia phát triển | Chốt quy tắc bán vé và thứ tự backlog, làm lịch chiếu, giá, báo cáo đối soát. Chuẩn bị dữ liệu để người đóng vai quản lý rạp nghiệm thu. |
| Hồ Văn Tài | Scrum Master, đồng thời tham gia phát triển | Gỡ trở ngại, điều phối review, phát triển giao diện mua vé trên mobile, sơ đồ ghế, thông báo trạng thái và ví vé. |
| Phùng Văn Toàn | Developer | Thiết kế dữ liệu giữ ghế, xử lý đồng thời, giao dịch thanh toán và xác nhận từng vé. |
| Nguyễn Trần Thiện Nhân | Developer | Phân quyền, tích hợp môi trường sandbox, kiểm thử xuyên suốt, triển khai staging và ghi nhận lỗi. |

Người đứng tên mỗi việc là đầu mối phối hợp. Cả nhóm cùng chịu trách nhiệm về phần mềm chạy được. Trước mỗi sprint, Developers chọn việc dựa trên mục tiêu và khả năng thực tế. Nếu một việc lớn vượt sức, tách theo tình huống khách hàng có thể demo.

## 3. Product Backlog theo thứ tự thực hiện

Mỗi dòng có thể dùng làm một thẻ công việc. **P0** cần cho hành trình mua và sử dụng vé. **P1** hoàn thiện trải nghiệm hoặc vận hành. Các điểm ước lượng (SP) là tương đối và cần được nhóm thống nhất khi lập kế hoạch.

| Mã · ưu tiên · SP | Nhu cầu và đầu việc | Đầu mối | Tiêu chí nghiệm thu |
|---|---|---|---|
| BV01 · P0 · 3 | Quản lý muốn đăng suất còn bán. Sinh dữ liệu demo theo ngày chạy, dùng giờ Việt Nam, chặn lịch chồng trong cùng phòng. | Sang | Tạo hai suất tương lai hợp lệ ở hai rạp. Suất trùng bị chặn. Suất đã bắt đầu không thể đặt dù còn mở trang cũ. |
| BV02 · P0 · 5 | Khách muốn tìm suất theo phim **hoặc** theo rạp. Đọc rạp/ngày từ dữ liệu và giữ bộ lọc khi quay lại. | Tài + Sang | Với cùng phim ở hai rạp, đổi rạp/ngày chỉ còn suất tương ứng. Ngày trống có thông báo và lựa chọn khác. Bấm giờ mở đúng phòng, đúng suất. |
| BV03 · P1 · 3 | Khách muốn quyết định nhanh trên điện thoại. Chỉnh trang khám phá, thẻ phim, nhãn tuổi, trailer và nút Mua vé theo hệ thống màu của nhóm. | Tài | Ở độ rộng 390 px và 1440 px, thời lượng, nhãn tuổi và đường mua vé dễ tìm; trang không tràn ngang. Trailer có nguồn thì phát, thiếu nguồn thì ẩn nút. |
| BV04 · P0 · 5 | Khách muốn mua bằng tài khoản của mình. Bỏ tài khoản mặc định khỏi luồng khách, bỏ chuyển vai trò và điều khiển demo khỏi bản công khai; kiểm tra quyền tại máy chủ. | Nhân + Toàn | Khách chưa đăng nhập vẫn tra lịch. Khi cần đăng nhập, khách quay lại suất đã chọn. Khách A chỉ thấy vé của A; người mua không có quyền vào POS hoặc quản trị. |
| BV05 · P0 · 8 | Khách muốn ghế được giữ trong thời gian xác nhận. Tạo đơn chờ, lưu chủ sở hữu và hạn giữ trong CSDL, dùng cùng nghiệp vụ cho POS và web. | Toàn + Nhân | Hai yêu cầu đồng thời từ web và POS chọn D4 cùng suất chỉ tạo một lượt giữ hợp lệ. Nếu chọn D4 và D5 mà D5 bận, toàn bộ lượt giữ bị từ chối và D4 vẫn trống. Chạy thử trên hệ quản trị dự kiến triển khai. |
| BV06 · P0 · 3 | Khách muốn biết ghế nào còn chọn được và bao lâu nữa hết hạn. Đồng bộ sơ đồ, đồng hồ theo hạn máy chủ, trạng thái đã bán và ghế bảo trì. | Tài + Toàn | Tải lại vẫn giữ nguyên hạn. Hết hạn trước khi bắt đầu thanh toán thì ghế tự mở cho khách khác; người cũ phải chọn lại. Khi có giao dịch chưa rõ kết quả, chuyển BV10. |
| BV07 · P0 · 5 | Khách muốn biết tổng tiền trước khi trả. Tính theo ngày giờ suất, định dạng, hạng ghế, combo và voucher; lưu đơn giá lúc xác nhận. | Sang + Tài | Bộ dữ liệu kiểm thử có suất sáng ngày thường và tối cuối tuần. Ba nơi chọn ghế, thanh toán và đơn đã mua khớp tổng; voucher không đủ điều kiện có lý do cụ thể. |
| BV08 · P0 · 5 | Khách muốn thanh toán qua một cổng thử nghiệm. Tạo mã tham chiếu, gửi số tiền từ đơn và cho phép quay về trang trạng thái. | Nhân + Toàn | Thanh toán sandbox thành công và hủy chủ động đều trở về đúng đơn. Nhấn hai lần hay tải lại không tạo hai khoản thu cho cùng lần thanh toán. |
| BV09 · P0 · 5 | Khách muốn nhận vé khi cổng xác nhận đã thu đúng tiền. Kiểm tra thông báo máy chủ, mã đơn, số tiền và xử lý thông báo lặp. | Toàn + Nhân | Đóng trình duyệt sau khi trả vẫn nhận vé. Cùng thông báo thành công gửi hai lần chỉ ghi nhận thu và phát vé một lần. Sai số tiền không phát vé. |
| BV10 · P0 · 5 | Khách và nhân viên muốn biết đơn đang chờ hay thất bại. Hiển thị trạng thái, tra cứu mã giao dịch và xử lý kết quả đến chậm. | Sang + Toàn | Giả lập cổng phản hồi sau hạn giữ. Hệ thống bảo vệ ghế trong lúc chờ đối soát; kết quả xác nhận thu thì phát vé một lần, xác nhận thất bại thì giải phóng ghế. |
| BV11 · P0 · 3 | Khách muốn mỗi người trong đơn có vé riêng. Hiển thị QR theo ghế trong Vé của tôi. | Tài | Đơn hai ghế có hai mã khác nhau, mỗi mã có phim, rạp, phòng, giờ và ghế. Khách mở lại vé được sau khi đăng xuất rồi đăng nhập. |
| BV12 · P0 · 5 | Nhân viên muốn soát đúng người, đúng suất. Tra theo mã vé và cập nhật đúng một vé trong giao dịch. | Toàn + Tài | Quét D4 chỉ đánh dấu D4. D5 vẫn dùng được sau đó. Quét lại D4 hoặc quét mã lạ bị từ chối, có thông báo và nhật ký. |
| BV13 · P1 · 3 | Quản lý muốn biết khoản thu và hoàn vé theo ca. Chốt quy tắc hoàn với PO, ghi lý do, người xử lý và điều chỉnh báo cáo. | Sang | Đơn hợp lệ được hoàn đúng một lần. Vé đã soát bị chặn. Với bộ giao dịch mẫu, thu trừ hoàn bằng tổng thực thu theo từng kênh. |
| BV14 · P0 · 3 | Nhóm muốn chạy thử bản có thể bàn giao. Chuẩn bị staging, dữ liệu tương đối theo ngày, cấu hình sandbox và hướng dẫn khởi chạy. | Nhân, cả nhóm kiểm thử | Một thành viên khác dựng bản từ Git. Hai trình duyệt và một điện thoại hoàn thành kịch bản mua → thanh toán thử → mở QR → soát vé. Lưu kết quả, phiên bản và lỗi còn mở. |

## 4. Sprint Backlog và bản demo cuối sprint

| Sprint | Mục tiêu và việc dự kiến | Phụ thuộc | Kịch bản Sprint Review |
|---|---|---|---|
| 1 · Tuần 1–2 · 16 SP | **Khách tìm được suất còn bán.** BV01–04. | Hai rạp, phim, phòng, ghế, hai tài khoản khách và một tài khoản nhân viên. | Quản lý đăng suất tối mai. Trên điện thoại, khách tìm theo rạp, xem phim và chọn đúng giờ. Đăng nhập xong vẫn ở đúng suất. Không lộ chức năng nhân viên. |
| 2 · Tuần 3–4 · 16 SP | **Khách giữ được ghế và nhận báo giá đúng.** BV05–07. | Lịch và người dùng của Sprint 1. PO chốt hạn giữ và bảng giá dùng chung. | Hai người cùng chọn D4 từ web và POS. Một người giữ thành công; người kia thấy trạng thái mới. Đợi hết hạn rồi đặt lại; so giá hai khung giờ. |
| 3 · Tuần 5–6 · 15 SP | **Khách trả tiền thử và biết kết quả kể cả khi cổng phản hồi chậm.** BV08–10. | Đơn giữ ghế, giá đã chốt, tài khoản sandbox, địa chỉ nhận thông báo từ cổng. Chuẩn bị tài khoản từ Sprint 1. | Demo ba giao dịch thành công, thất bại và phản hồi chậm. Gửi lại thông báo thành công; nhóm đối chiếu đơn, vé và tiền. |
| 4 · Tuần 7–8 · 14 SP | **Vé dùng được tại cửa rạp và doanh thu đối chiếu được.** BV11–14. | Đơn và giao dịch đã xác nhận của Sprint 3. | Hai khách cùng đơn đến khác giờ. Nhân viên soát từng người, thử quét lặp; quản lý đối chiếu thu và hoàn. Nhóm chạy lại trên staging. |

### Công việc mở đầu Sprint 1

| Ai | Việc bắt đầu | Bàn giao để người khác làm tiếp |
|---|---|---|
| Sang | Chốt định nghĩa suất còn bán, thời điểm ngừng nhận vé, phạm vi hai rạp. Tạo dữ liệu có suất hôm qua, hôm nay, ngày mai. | Bộ lịch mẫu có kết quả mong đợi cho từng bộ lọc. |
| Tài | Dựng luồng Khám phá → Chi tiết phim → chọn rạp/ngày/giờ bằng dữ liệu của Sang. Chỉnh nút mua, trạng thái hết suất và giao diện mobile. | Hai luồng mua theo phim và theo rạp có thể thao tác bằng bàn phím và cảm ứng. |
| Toàn | Viết truy vấn lấy suất theo phim, rạp, ngày địa phương, định dạng và thời điểm mở bán. Chặn suất cũ ở bước xác nhận. | Truy vấn dùng chung cho hai luồng và test qua thời điểm đổi ngày. |
| Nhân | Cấu hình dữ liệu test độc lập, test quyền của ba vai trò, chuẩn bị môi trường staging và yêu cầu thông tin sandbox. | Bộ test hồi quy cùng kết quả trên một màn hình điện thoại và một màn hình desktop. |

## 5. Vận hành Scrum và tiêu chuẩn hoàn thành

- **Sprint Planning.** PO mang backlog đã xếp thứ tự; cả nhóm thống nhất một mục tiêu. Developers chọn các thẻ phù hợp, chia đầu việc và ghi phụ thuộc ngay trên thẻ.
- **Daily Scrum.** Mỗi ngày làm việc dành 15 phút kiểm tra tiến độ tới Sprint Goal. Ví dụ, nếu giao diện đang chờ dữ liệu lịch, Tài và Toàn chốt cấu trúc dữ liệu ngay sau buổi họp.
- **Sprint Review.** Cuối sprint, mời người đóng vai khách, nhân viên, quản lý dùng bản chạy được. PO ghi nhận phản hồi và sắp lại backlog.
- **Retrospective.** Sau Review, chọn một thay đổi cụ thể cho sprint tới, ghi người thực hiện và thời điểm kiểm tra lại.
- **Bảng việc.** Backlog → Sẵn sàng → Đang làm → Chờ review/test → Hoàn thành. Gắn nhãn “Bị chặn” cùng lý do, người xử lý. Tất cả BV01–14 ban đầu là việc dự kiến.
- **Definition of Done.** Mã đã được một người khác review và tích hợp; tiêu chí nghiệm thu trên thẻ đạt; test hồi quy liên quan đạt; luồng giao diện đã kiểm tra trên mobile và desktop; có dữ liệu demo tái lập và bằng chứng test; thay đổi trạng thái, bảng hoặc quyền đã được cập nhật trong đặc tả liên quan. Thẻ còn lỗi gây bán trùng ghế, thu trùng tiền hoặc quét sai vé tiếp tục nằm trong backlog.

## 6. Dùng kết quả cho hai môn

- **PTTKHĐT.** Với mỗi tính năng làm xong, nối Use Case với màn hình, lớp giao diện, lớp nghiệp vụ, lớp truy cập dữ liệu và sơ đồ tuần tự. Với giữ ghế/thanh toán, vẽ đủ nhánh hết hạn, thất bại và chờ đối soát.
- **CNPM.** Dùng cùng mã BV để nối yêu cầu → thay đổi dữ liệu → xử lý nút → test case và kết quả chạy. Định lượng combo, nhập nguyên liệu và kiểm kê cuối ca thuộc phần mở rộng theo Lab CNPM; xếp tiếp sau khi luồng mua vé hoạt động ổn định.
- **Sau bản sandbox.** PO và đơn vị vận hành quyết định ngày mở bán thật sau khi có cấu hình sản xuất của nhà cung cấp, kênh hỗ trợ, người xử lý đối soát và quy trình khôi phục. Tích điểm, chiến dịch khuyến mãi, email vé và nhiều cổng thanh toán là các hạng mục có thể sắp lại theo phản hồi khách dùng thử.

Tham khảo [lịch chiếu CGV Việt Nam](https://lichchieu.cgv.vn/) và [Scrum Guide](https://scrumguides.org/scrum-guide.html).
