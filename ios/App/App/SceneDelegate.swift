import UIKit
import Capacitor

class SceneDelegate: UIResponder, UIWindowSceneDelegate {
    var window: UIWindow?

    func scene(_ scene: UIScene, willConnectTo session: UISceneSession, options connectionOptions: UIScene.ConnectionOptions) {
        guard let windowScene = scene as? UIWindowScene else { return }

        window = UIWindow(windowScene: windowScene)
        let controller = EftkadViewController()
        window?.rootViewController = controller
        window?.makeKeyAndVisible()

        // Launched by tapping a shared visit link
        if let url = connectionOptions.userActivities.first(where: { $0.activityType == NSUserActivityTypeBrowsingWeb })?.webpageURL {
            controller.openSharedLink(url)
        }

        SceneDelegateProxy.shared.scene(scene, willConnectTo: session, options: connectionOptions)
    }

    func sceneDidBecomeActive(_ scene: UIScene) {
        syncAppIcon()
    }

    /// Seasonal app icon: the site's /branding.json follows its CHRISTMAS_ICON flag. iOS only allows
    /// the switch while the app is active, and tells the user about it with its own alert.
    private func syncAppIcon() {
        guard let url = URL(string: "https://eftkad.avarewase.com/branding.json") else { return }
        let request = URLRequest(url: url, cachePolicy: .reloadIgnoringLocalCacheData, timeoutInterval: 8)
        URLSession.shared.dataTask(with: request) { data, response, _ in
            // unreachable or a bad answer: keep the current icon
            guard (response as? HTTPURLResponse)?.statusCode == 200, let data = data,
                  let json = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
                  let christmas = json["christmasIcon"] as? Bool else { return }
            DispatchQueue.main.async {
                let app = UIApplication.shared
                let name: String? = christmas ? "AppIcon-Christmas" : nil
                guard app.supportsAlternateIcons, app.alternateIconName != name else { return }
                app.setAlternateIconName(name)
            }
        }.resume()
    }

    func scene(_ scene: UIScene, openURLContexts URLContexts: Set<UIOpenURLContext>) {
        SceneDelegateProxy.shared.scene(scene, openURLContexts: URLContexts)
    }

    func scene(_ scene: UIScene, continue userActivity: NSUserActivity) {
        if userActivity.activityType == NSUserActivityTypeBrowsingWeb, let url = userActivity.webpageURL {
            (window?.rootViewController as? EftkadViewController)?.openSharedLink(url)
        }
        SceneDelegateProxy.shared.scene(scene, continue: userActivity)
    }
}
