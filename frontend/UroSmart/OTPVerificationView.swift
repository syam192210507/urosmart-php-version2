import SwiftUI

struct OTPVerificationView: View {
    let phoneNumber: String
    let devOtp: String? // For development convenience
    @Binding var isPresented: Bool
    
    @State private var otp = ""
    @State private var navigateToReset = false
    
    // Responsive sizing
    private var isSmallDevice: Bool { DeviceType.current.isSmallDevice }
    private var horizontalPadding: CGFloat { ResponsiveSize.shared.horizontalPadding }
    
    var body: some View {
        ZStack {
            // Gradient background matching app style
            LinearGradient(
                gradient: Gradient(colors: [
                    Color(red: 0.2, green: 0.4, blue: 1.0),
                    Color(red: 0.0, green: 0.8, blue: 0.6)
                ]),
                startPoint: .top,
                endPoint: .bottom
            )
            .ignoresSafeArea()
            
            ScrollView {
                VStack {
                    Spacer(minLength: isSmallDevice ? 40 : 60)
                    
                    VStack(spacing: isSmallDevice ? 20 : 24) {
                        // Icon
                        ZStack {
                            Circle()
                                .fill(Color(red: 0.3, green: 0.5, blue: 1.0))
                                .frame(width: isSmallDevice ? 70 : 80, height: isSmallDevice ? 70 : 80)
                            
                            Image(systemName: "message")
                                .font(.system(size: isSmallDevice ? 34 : 40))
                                .foregroundColor(.white)
                        }
                        .padding(.top, isSmallDevice ? 20 : 24)
                        
                        // Title and description
                        VStack(spacing: 8) {
                            Text("Enter OTP")
                                .font(.system(size: isSmallDevice ? 20 : 22, weight: .semibold))
                                .foregroundColor(.black)
                            
                            Text("We sent a code to \(phoneNumber)")
                                .font(.system(size: isSmallDevice ? 12 : 14))
                                .foregroundColor(.gray)
                                .multilineTextAlignment(.center)
                                .padding(.horizontal, 8)
                        }
                        
                        // Dev OTP display (for testing)
                        if let devOtp = devOtp {
                            HStack(spacing: 6) {
                                Image(systemName: "info.circle.fill")
                                    .font(.system(size: 12))
                                    .foregroundColor(.orange)
                                Text("Dev OTP: \(devOtp)")
                                    .font(.system(size: 12, weight: .medium))
                                    .foregroundColor(.orange)
                            }
                            .padding(.horizontal, 12)
                            .padding(.vertical, 8)
                            .background(Color.orange.opacity(0.1))
                            .cornerRadius(8)
                            .onAppear {
                                // Auto-fill for convenience
                                otp = devOtp
                            }
                        }
                        
                        // OTP input field
                        TextField("000000", text: $otp)
                            .font(.system(size: isSmallDevice ? 28 : 32, weight: .bold, design: .monospaced))
                            .multilineTextAlignment(.center)
                            .keyboardType(.numberPad)
                            .padding(.vertical, isSmallDevice ? 14 : 16)
                            .background(Color(.systemGray6))
                            .cornerRadius(12)
                            .padding(.horizontal, isSmallDevice ? 32 : 40)
                            .disableKeyboardAccessory()
                            .onChange(of: otp) { _, newValue in
                                if newValue.count > 6 {
                                    otp = String(newValue.prefix(6))
                                }
                            }
                        
                        // Verify button
                        Button(action: {
                            if otp.count == 6 {
                                navigateToReset = true
                            }
                        }) {
                            Text("Verify")
                                .font(.system(size: isSmallDevice ? 14 : 16, weight: .medium))
                                .frame(maxWidth: .infinity)
                                .padding(.vertical, isSmallDevice ? 12 : 14)
                                .background(otp.count != 6 ? Color.blue.opacity(0.5) : Color.blue)
                                .foregroundColor(.white)
                                .cornerRadius(8)
                        }
                        .padding(.horizontal, 8)
                        .padding(.top, isSmallDevice ? 8 : 12)
                        .disabled(otp.count != 6)
                        
                        // Resend code button
                        Button(action: {
                            // Request new OTP
                        }) {
                            Text("Didn't receive code? Resend")
                                .font(.system(size: isSmallDevice ? 11 : 12))
                                .foregroundColor(.gray)
                        }
                        .padding(.bottom, isSmallDevice ? 24 : 30)
                    }
                    .background(Color.white)
                    .cornerRadius(ResponsiveSize.shared.cardCornerRadius)
                    .padding(.horizontal, horizontalPadding)
                    
                    Spacer(minLength: isSmallDevice ? 40 : 60)
                }
            }
            .navigationDestination(isPresented: $navigateToReset) {
                ResetPasswordView(phoneNumber: phoneNumber, otp: otp, isPresented: $isPresented)
            }
        }
        .navigationBarTitle("Verification", displayMode: .inline)
        .navigationBarHidden(false)
    }
}

struct OTPVerificationView_Previews: PreviewProvider {
    static var previews: some View {
        OTPVerificationView(phoneNumber: "+1234567890", devOtp: "123456", isPresented: .constant(true))
    }
}
