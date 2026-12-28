class App {
	public constructor() {
		console.log('Hello World');

		this.clickCSRF();
	}

	public getCookie(name) {
		return document.cookie
		               .split('; ')
		               .find(row => row.startsWith(name + '='))
		               ?.split('=')[1];
	}

	public clickCSRF() {
		jQuery(($) => {
			// Class có tên plugin: các plugin WPSP cùng bật đều nạp file này, dùng chung class thì bấm một nút là tất cả cùng gửi.
			$('body').on('click', '.wpsp-lite-button-csrf', (e) => {
				// Lấy từ route, không ghi cứng "/wp-json/": sai khi WordPress nằm trong thư mục con hoặc tắt đường dẫn đẹp.
				let url = $(e.currentTarget).data('url');
				// Lite không có session, cookie XSRF: middleware PreventRequestForgery kiểm tra nonce "wp_rest" của WordPress.
				let nonce = $(e.currentTarget).closest('form').find('input[name="_wpnonce"]').val();
				let append = $(e.currentTarget).data('append');
				if (append) {
					nonce += append;
				}

				fetch(url, {
					method     : 'POST',
					credentials: 'include',
					headers    : {
						'Content-Type'    : 'application/json',
						'X-WP-Nonce'      : nonce,
						'X-Requested-With': 'XMLHttpRequest'
					},
					body       : JSON.stringify({})
				}).then(r => {
					const isOk = r.ok;
					const status = r.status;
					return r.json().then((data: any) => ({isOk, status, data}));
				}).then(({isOk, status, data}) => {
					if (isOk) {
						(<any>window).toastr.success(data.data?.message || data.message || "Thành công!");
					}
					else {
						const errorMsg = status === 429
							? "Bạn đã thao tác quá nhanh. Vui lòng thử lại sau!"
							: (data.message || "Đã có lỗi xảy ra!");

						(<any>window).toastr.error(errorMsg);
					}

					console.log(data.message);
				}).catch(err => {
					(<any>window).toastr.error("Không thể kết nối đến máy chủ.");
				});
			});
		});
	}
}

new App();